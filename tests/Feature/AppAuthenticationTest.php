<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class AppAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_app_pages(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/cctv')->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_access_app_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_login_page_uses_generic_placeholders_instead_of_default_credentials(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('placeholder="Masukkan username atau email"', false);
        $response->assertSee('placeholder="Masukkan password"', false);
        $response->assertDontSee('Admin / admin@monitoring.com', false);
        $response->assertDontSee('value="Admin"', false);
        $response->assertDontSee('value="admin123"', false);
    }

    public function test_public_registration_creates_a_management_account_not_an_admin(): void
    {
        Notification::fake();

        $this->post(route('register.post'), [
            'nama' => 'Petugas Baru',
            'email' => 'petugas@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'petugas@example.com')->firstOrFail();

        $this->assertSame('manajemen', $user->role);
        $this->assertFalse($user->isAdmin());
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_users_cannot_access_application_pages(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee($user->email);
    }

    public function test_signed_verification_link_marks_email_as_verified(): void
    {
        $user = User::factory()->unverified()->create();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_google_login_shows_configuration_message_when_credentials_are_missing(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get(route('google.login'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env.');
    }

    public function test_google_registration_creates_a_verified_management_account(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        $googleUser = GoogleUser::fake([
            'id' => 'google-user-123',
            'name' => 'Google User',
            'email' => 'google-user@example.com',
            'email_verified' => true,
        ]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'google-user@example.com')->firstOrFail();

        $this->assertSame('manajemen', $user->role);
        $this->assertSame('google-user-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_registration_rejects_an_unverified_google_email(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        $googleUser = GoogleUser::fake([
            'id' => 'google-user-456',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Google tidak memberikan email terverifikasi untuk akun ini.');

        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }
}
