@extends('layouts.guest')

@section('title', 'Beranda')

@section('content')
<main class="landing">
    <header class="landing-header">
        <a class="landing-brand" href="{{ route('landing') }}" aria-label="Beranda SIMAPEL">
            <img src="{{ asset('favicon.svg') }}" alt="">
            <span>SIMAPEL</span>
        </a>
        @auth
            <a class="btn btn-outline" href="{{ route('dashboard') }}">Buka dashboard</a>
        @else
            <a class="btn" href="{{ route('login') }}">Masuk</a>
        @endauth
    </header>

    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="landing-copy">
            <p class="landing-eyebrow">BLSDM Komdigi Yogyakarta</p>
            <h1 id="landing-title">Satu jalur untuk memantau perjalanan pelatihan.</h1>
            <p class="landing-lead">SIMAPEL membantu tim mengelola informasi pelatihan, penugasan, komunikasi, dan administrasi dari rencana hingga selesai.</p>
            @auth
                <a class="btn landing-action" href="{{ route('dashboard') }}">Lanjutkan ke dashboard</a>
            @else
                <a class="btn landing-action" href="{{ route('login') }}">Masuk ke SIMAPEL</a>
            @endauth
        </div>
        <div class="landing-mark" aria-hidden="true">
            <img src="{{ asset('favicon.svg') }}" alt="">
            <span class="landing-mark-label">Mulai</span>
            <span class="landing-mark-label finish">Selesai</span>
        </div>
    </section>

    <section class="landing-flow" aria-labelledby="flow-title">
        <div class="landing-section-heading">
            <p class="landing-eyebrow">Alur kerja</p>
            <h2 id="flow-title">Dari rencana sampai tindak lanjut</h2>
        </div>
        <ol class="landing-steps">
            <li>
                <span class="landing-step-number">01</span>
                <h3>Rencanakan</h3>
                <p>Susun informasi pelatihan dan jalur pembelajarannya.</p>
            </li>
            <li>
                <span class="landing-step-number">02</span>
                <h3>Tugaskan</h3>
                <p>Atur peran tim dan periksa potensi bentrok penugasan.</p>
            </li>
            <li>
                <span class="landing-step-number">03</span>
                <h3>Jalankan</h3>
                <p>Kelola komunikasi, mitra, wilayah, dan jadwal pelatihan.</p>
            </li>
            <li>
                <span class="landing-step-number">04</span>
                <h3>Selesaikan</h3>
                <p>Pantau BAP, SK, ST, serta tenggat administrasi sampai tuntas.</p>
            </li>
        </ol>
    </section>

    <section class="landing-footer" aria-label="Informasi SIMAPEL">
        <p>SIMAPEL adalah sistem pendukung administrasi dan pemantauan pelatihan regional.</p>
        <a href="{{ route('login') }}">Akses pengguna internal</a>
    </section>
</main>
@endsection
