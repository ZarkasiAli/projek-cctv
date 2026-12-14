<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - Sistem Monitoring Kelas & CCTV</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen flex items-center justify-center bg-slate-100 p-4">
    <main class="w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path d="M4 5h16v14H4z"></path>
                    <path d="m4 7 8 6 8-6"></path>
                </svg>
            </div>
            <h1 class="text-2xl font-black text-slate-900">Verifikasi email</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Kami mengirim tautan verifikasi ke <strong>{{ Auth::user()->email }}</strong>.
                Buka email tersebut untuk mengaktifkan akses aplikasi.
            </p>
        </div>

        @if (session('status') === 'verification-link-sent')
            <p class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
                Tautan verifikasi baru telah dikirim.
            </p>
        @endif

        <form action="{{ route('verification.send') }}" method="POST">
            @csrf
            <button type="submit"
                class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white hover:bg-blue-700">
                Kirim ulang tautan verifikasi
            </button>
        </form>

        <form action="{{ route('logout') }}" method="POST" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
                Keluar
            </button>
        </form>
    </main>
</body>

</html>
