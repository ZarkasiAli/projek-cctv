<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleController extends Controller
{
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        return $this->redirectToGoogleWithMode($request, 'login');
    }

    public function redirectToGoogleRegistration(Request $request): RedirectResponse
    {
        return $this->redirectToGoogleWithMode($request, 'register');
    }

    private function redirectToGoogleWithMode(Request $request, string $mode): RedirectResponse
    {
        if (! $this->hasGoogleCredentials()) {
            return $this->missingCredentialsResponse();
        }

        $request->session()->put('google_auth_mode', $mode);

        /** @var GoogleProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->with(['prompt' => 'select_account'])->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if (! $this->hasGoogleCredentials()) {
            return $this->missingCredentialsResponse();
        }

        try {
            /** @var \Laravel\Socialite\Two\User $googleUser */
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')->with('error', 'Sesi login Google kedaluwarsa. Silakan coba lagi.');
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();
        $googleData = $googleUser->getRaw();
        $emailIsVerified = filter_var(
            $googleData['email_verified'] ?? $googleData['verified_email'] ?? false,
            FILTER_VALIDATE_BOOLEAN,
        );

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $emailIsVerified) {
            return redirect()->route('login')->with('error', 'Google tidak memberikan email terverifikasi untuk akun ini.');
        }

        if (! is_string($googleId) || $googleId === '') {
            return redirect()->route('login')->with('error', 'Google tidak memberikan identitas akun yang valid.');
        }

        $authMode = $request->session()->pull('google_auth_mode', 'login');
        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', $email)->first();

        if ($authMode === 'register' && $user !== null) {
            return redirect()->route('login')->with('error', 'Akun dengan email Google ini sudah terdaftar. Silakan login.');
        }

        if ($authMode !== 'register' && $user === null) {
            return redirect()->route('login')->with('error', 'Akun Google ini belum terdaftar. Silakan daftar terlebih dahulu.');
        }

        if ($user !== null && $user->google_id !== null && $user->google_id !== $googleId) {
            return redirect()->route('login')->with('error', 'Email ini sudah terhubung ke akun Google lain.');
        }

        if ($user !== null && ! $user->status_aktif) {
            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan. Silakan hubungi Super Admin.');
        }

        if ($authMode === 'register') {
            $user = User::create([
                'nama' => $googleUser->getName() ?: strstr($email, '@', true),
                'email' => $email,
                'password' => Str::random(64),
                'role' => 'manajemen',
                'status_aktif' => true,
                'google_id' => $googleId,
            ]);
        }

        if ($user->email_verified_at === null || $user->google_id === null) {
            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => now(),
            ])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function hasGoogleCredentials(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    private function missingCredentialsResponse(): RedirectResponse
    {
        return redirect()->route('login')->with(
            'error',
            'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env.',
        );
    }
}
