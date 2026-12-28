@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<main class="auth-wrap">
    <div class="login-journey">
        <section class="login-intro" aria-labelledby="journey-title">
            <div class="auth-mark"><svg class="simapel-brand-logo simapel-brand-logo--dark" xmlns="http://www.w3.org/2000/svg" viewBox="12 12 104 104" width="44" height="44" fill="none" role="img" aria-label="Logo SIMAPEL"><defs><linearGradient id="lg-royal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2255C7"/><stop offset="100%" stop-color="#2D6CE2"/></linearGradient><linearGradient id="lg-mid" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1F5BBC"/><stop offset="100%" stop-color="#2A74D4"/></linearGradient><linearGradient id="lg-sky" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2D9CE0"/><stop offset="100%" stop-color="#45B7F0"/></linearGradient><linearGradient id="lg-mint" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1FC69B"/><stop offset="100%" stop-color="#42E0B6"/></linearGradient><linearGradient id="lg-teal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2BC0B1"/><stop offset="100%" stop-color="#49D6C5"/></linearGradient></defs><rect x="66" y="15" width="20" height="18" rx="3.5" fill="url(#lg-mid)"/><rect x="42" y="95" width="20" height="18" rx="3.5" fill="url(#lg-mid)"/><rect x="60" y="22.2" width="32" height="3.6" rx="1.8" fill="#4AE4FC"/><rect x="60" y="62.2" width="8" height="3.6" rx="1.2" fill="#2AD3B5"/><rect x="36" y="102.2" width="32" height="3.6" rx="1.8" fill="#46B8F8"/><path d="M18 31.5 C18 30.8 18.4 30.1 19 29.5 L34.5 15.8 C35.5 15 38 15.4 38 17 V31 C38 32.1 37.1 33 36 33 H19.5 C18.6 33 18 32.3 18 31.5 Z" fill="url(#lg-royal)"/><rect x="42" y="15" width="20" height="18" rx="3.5" fill="url(#lg-royal)"/><rect x="90" y="15" width="20" height="18" rx="3.5" fill="url(#lg-mint)"/><rect x="18" y="35" width="20" height="18" rx="3.5" fill="url(#lg-sky)"/><path d="M18 56.5 C18 55.7 18.6 55 19.5 55 H36 C37.1 55 38 55.9 38 57 V71 C38 72.6 35.5 73 34.5 72.2 L19 58.5 C18.4 57.9 18 57.2 18 56.5 Z" fill="url(#lg-sky)"/><rect x="42" y="55" width="20" height="18" rx="3.5" fill="url(#lg-mint)"/><rect x="66" y="55" width="20" height="18" rx="3.5" fill="url(#lg-sky)"/><path d="M90 57 C90 55.4 92.5 55 93.5 55.8 L109 69.5 C109.6 70.1 110 70.8 110 71.5 C110 72.3 109.4 73 108.5 73 H92 C90.9 73 90 72.1 90 71 Z" fill="url(#lg-teal)"/><rect x="90" y="75" width="20" height="18" rx="3.5" fill="url(#lg-sky)"/><rect x="18" y="95" width="20" height="18" rx="3.5" fill="url(#lg-royal)"/><rect x="66" y="95" width="20" height="18" rx="3.5" fill="#FFFFFF"/><path d="M90 97 C90 95.9 90.9 95 92 95 H108.5 C109.4 95 110 95.7 110 96.5 C110 97.2 109.6 97.9 109 98.5 L93.5 112.2 C92.5 113 90 112.6 90 111 Z" fill="url(#lg-royal)"/></svg><svg class="simapel-brand-logo simapel-brand-logo--light" xmlns="http://www.w3.org/2000/svg" viewBox="12 12 104 104" width="44" height="44" fill="none" role="img" aria-label="Logo SIMAPEL"><defs><linearGradient id="lgl-royal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1D4ED8"/><stop offset="100%" stop-color="#2563EB"/></linearGradient><linearGradient id="lgl-mid" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1E4FB8"/><stop offset="100%" stop-color="#2568C9"/></linearGradient><linearGradient id="lgl-sky" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0284C7"/><stop offset="100%" stop-color="#38BDF8"/></linearGradient><linearGradient id="lgl-mint" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0D9488"/><stop offset="100%" stop-color="#2DD4BF"/></linearGradient><linearGradient id="lgl-teal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#14B8A6"/><stop offset="100%" stop-color="#34D399"/></linearGradient></defs><rect x="66" y="15" width="20" height="18" rx="3.5" fill="url(#lgl-mid)"/><rect x="42" y="95" width="20" height="18" rx="3.5" fill="url(#lgl-mid)"/><rect x="60" y="22.2" width="32" height="3.6" rx="1.8" fill="#0EA5E9"/><rect x="60" y="62.2" width="8" height="3.6" rx="1.2" fill="#0D9488"/><rect x="36" y="102.2" width="32" height="3.6" rx="1.8" fill="#3B82F6"/><path d="M18 31.5 C18 30.8 18.4 30.1 19 29.5 L34.5 15.8 C35.5 15 38 15.4 38 17 V31 C38 32.1 37.1 33 36 33 H19.5 C18.6 33 18 32.3 18 31.5 Z" fill="url(#lgl-royal)"/><rect x="42" y="15" width="20" height="18" rx="3.5" fill="url(#lgl-royal)"/><rect x="90" y="15" width="20" height="18" rx="3.5" fill="url(#lgl-mint)"/><rect x="18" y="35" width="20" height="18" rx="3.5" fill="url(#lgl-sky)"/><path d="M18 56.5 C18 55.7 18.6 55 19.5 55 H36 C37.1 55 38 55.9 38 57 V71 C38 72.6 35.5 73 34.5 72.2 L19 58.5 C18.4 57.9 18 57.2 18 56.5 Z" fill="url(#lgl-sky)"/><rect x="42" y="55" width="20" height="18" rx="3.5" fill="url(#lgl-mint)"/><rect x="66" y="55" width="20" height="18" rx="3.5" fill="url(#lgl-sky)"/><path d="M90 57 C90 55.4 92.5 55 93.5 55.8 L109 69.5 C109.6 70.1 110 70.8 110 71.5 C110 72.3 109.4 73 108.5 73 H92 C90.9 73 90 72.1 90 71 Z" fill="url(#lgl-teal)"/><rect x="90" y="75" width="20" height="18" rx="3.5" fill="url(#lgl-sky)"/><rect x="18" y="95" width="20" height="18" rx="3.5" fill="url(#lgl-royal)"/><rect x="66" y="95" width="20" height="18" rx="3.5" fill="#0B1526"/><path d="M90 97 C90 95.9 90.9 95 92 95 H108.5 C109.4 95 110 95.7 110 96.5 C110 97.2 109.6 97.9 109 98.5 L93.5 112.2 C92.5 113 90 112.6 90 111 Z" fill="url(#lgl-royal)"/></svg></div>
            <p class="login-eyebrow">BLSDM Komdigi Yogyakarta</p>
            <h1 id="journey-title">Satu jalur untuk memantau perjalanan pelatihan.</h1>
            <p class="login-lead">SIMAPEL mendampingi tim dari rencana sampai administrasi pelatihan selesai.</p>
            <ol class="login-flow">
                <li><span>01</span><div><strong>Rencanakan</strong><small>Susun informasi dan jalur pembelajaran.</small></div></li>
                <li><span>02</span><div><strong>Tugaskan</strong><small>Atur peran tim dan periksa bentrok.</small></div></li>
                <li><span>03</span><div><strong>Jalankan</strong><small>Kelola komunikasi dan jadwal pelatihan.</small></div></li>
                <li><span>04</span><div><strong>Selesaikan</strong><small>Pantau administrasi hingga tuntas.</small></div></li>
            </ol>
        </section>

        <form method="POST" action="{{ route('login.store') }}" class="auth-card" aria-labelledby="login-title">
            @csrf
            <h2 class="auth-title" id="login-title">Masuk ke SIMAPEL</h2>
            <p>Sistem Informasi Pengelolaan Pelatihan Regional</p>

            @if (session('success'))
                <div class="auth-alert success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="auth-alert error" role="alert">{{ $errors->first() }}</div>
            @endif

            <label for="nip">NIP atau Email</label>
            <input id="nip" name="nip" value="{{ old('nip') }}" required maxlength="255"
                   autocomplete="username" autofocus placeholder="18 digit NIP atau alamat email"
                   aria-describedby="login-help">

            <label for="password">Kata sandi</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">

            <button type="submit" class="btn auth-submit">Masuk</button>

            <div class="auth-helper" id="login-help">
                Gunakan NIP terverifikasi. Hubungi Super Admin bila belum memiliki akun. Peserta pelatihan tidak memiliki akun login.
            </div>
            <p class="footnote mt-12">Untuk keamanan sistem, SIMAPEL mencatat waktu akses, alamat IP, dan perangkat yang digunakan saat masuk.</p>
        </form>
    </div>
</main>
<x-visitor-counter />
@endsection
