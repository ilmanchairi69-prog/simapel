<!doctype html>
<html lang="id" data-theme="{{ ($_COOKIE['simapel_theme'] ?? 'dark') === 'light' ? 'light' : 'dark' }}">
<head>
    @include('partials.head')
</head>
<body>
@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
@endphp
<a class="skip-link" href="#konten">Lewati ke konten utama</a>
<div class="layout">
    <aside class="sidebar" id="mobile-nav-drawer" aria-label="Navigasi utama">
        <div class="brand">
            <div class="brand-mark"><svg class="simapel-brand-logo simapel-brand-logo--dark" xmlns="http://www.w3.org/2000/svg" viewBox="12 12 104 104" width="36" height="36" fill="none" role="img" aria-label="Logo SIMAPEL"><defs><linearGradient id="g-royal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2255C7"/><stop offset="100%" stop-color="#2D6CE2"/></linearGradient><linearGradient id="g-mid" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1F5BBC"/><stop offset="100%" stop-color="#2A74D4"/></linearGradient><linearGradient id="g-sky" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2D9CE0"/><stop offset="100%" stop-color="#45B7F0"/></linearGradient><linearGradient id="g-mint" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1FC69B"/><stop offset="100%" stop-color="#42E0B6"/></linearGradient><linearGradient id="g-teal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2BC0B1"/><stop offset="100%" stop-color="#49D6C5"/></linearGradient></defs><rect x="66" y="15" width="20" height="18" rx="3.5" fill="url(#g-mid)"/><rect x="42" y="95" width="20" height="18" rx="3.5" fill="url(#g-mid)"/><rect x="60" y="22.2" width="32" height="3.6" rx="1.8" fill="#4AE4FC"/><rect x="60" y="62.2" width="8" height="3.6" rx="1.2" fill="#2AD3B5"/><rect x="36" y="102.2" width="32" height="3.6" rx="1.8" fill="#46B8F8"/><path d="M18 31.5 C18 30.8 18.4 30.1 19 29.5 L34.5 15.8 C35.5 15 38 15.4 38 17 V31 C38 32.1 37.1 33 36 33 H19.5 C18.6 33 18 32.3 18 31.5 Z" fill="url(#g-royal)"/><rect x="42" y="15" width="20" height="18" rx="3.5" fill="url(#g-royal)"/><rect x="90" y="15" width="20" height="18" rx="3.5" fill="url(#g-mint)"/><rect x="18" y="35" width="20" height="18" rx="3.5" fill="url(#g-sky)"/><path d="M18 56.5 C18 55.7 18.6 55 19.5 55 H36 C37.1 55 38 55.9 38 57 V71 C38 72.6 35.5 73 34.5 72.2 L19 58.5 C18.4 57.9 18 57.2 18 56.5 Z" fill="url(#g-sky)"/><rect x="42" y="55" width="20" height="18" rx="3.5" fill="url(#g-mint)"/><rect x="66" y="55" width="20" height="18" rx="3.5" fill="url(#g-sky)"/><path d="M90 57 C90 55.4 92.5 55 93.5 55.8 L109 69.5 C109.6 70.1 110 70.8 110 71.5 C110 72.3 109.4 73 108.5 73 H92 C90.9 73 90 72.1 90 71 Z" fill="url(#g-teal)"/><rect x="90" y="75" width="20" height="18" rx="3.5" fill="url(#g-sky)"/><rect x="18" y="95" width="20" height="18" rx="3.5" fill="url(#g-royal)"/><rect x="66" y="95" width="20" height="18" rx="3.5" fill="#FFFFFF"/><path d="M90 97 C90 95.9 90.9 95 92 95 H108.5 C109.4 95 110 95.7 110 96.5 C110 97.2 109.6 97.9 109 98.5 L93.5 112.2 C92.5 113 90 112.6 90 111 Z" fill="url(#g-royal)"/></svg><svg class="simapel-brand-logo simapel-brand-logo--light" xmlns="http://www.w3.org/2000/svg" viewBox="12 12 104 104" width="36" height="36" fill="none" role="img" aria-label="Logo SIMAPEL"><defs><linearGradient id="gl-royal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1D4ED8"/><stop offset="100%" stop-color="#2563EB"/></linearGradient><linearGradient id="gl-mid" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1E4FB8"/><stop offset="100%" stop-color="#2568C9"/></linearGradient><linearGradient id="gl-sky" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0284C7"/><stop offset="100%" stop-color="#38BDF8"/></linearGradient><linearGradient id="gl-mint" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0D9488"/><stop offset="100%" stop-color="#2DD4BF"/></linearGradient><linearGradient id="gl-teal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#14B8A6"/><stop offset="100%" stop-color="#34D399"/></linearGradient></defs><rect x="66" y="15" width="20" height="18" rx="3.5" fill="url(#gl-mid)"/><rect x="42" y="95" width="20" height="18" rx="3.5" fill="url(#gl-mid)"/><rect x="60" y="22.2" width="32" height="3.6" rx="1.8" fill="#0EA5E9"/><rect x="60" y="62.2" width="8" height="3.6" rx="1.2" fill="#0D9488"/><rect x="36" y="102.2" width="32" height="3.6" rx="1.8" fill="#3B82F6"/><path d="M18 31.5 C18 30.8 18.4 30.1 19 29.5 L34.5 15.8 C35.5 15 38 15.4 38 17 V31 C38 32.1 37.1 33 36 33 H19.5 C18.6 33 18 32.3 18 31.5 Z" fill="url(#gl-royal)"/><rect x="42" y="15" width="20" height="18" rx="3.5" fill="url(#gl-royal)"/><rect x="90" y="15" width="20" height="18" rx="3.5" fill="url(#gl-mint)"/><rect x="18" y="35" width="20" height="18" rx="3.5" fill="url(#gl-sky)"/><path d="M18 56.5 C18 55.7 18.6 55 19.5 55 H36 C37.1 55 38 55.9 38 57 V71 C38 72.6 35.5 73 34.5 72.2 L19 58.5 C18.4 57.9 18 57.2 18 56.5 Z" fill="url(#gl-sky)"/><rect x="42" y="55" width="20" height="18" rx="3.5" fill="url(#gl-mint)"/><rect x="66" y="55" width="20" height="18" rx="3.5" fill="url(#gl-sky)"/><path d="M90 57 C90 55.4 92.5 55 93.5 55.8 L109 69.5 C109.6 70.1 110 70.8 110 71.5 C110 72.3 109.4 73 108.5 73 H92 C90.9 73 90 72.1 90 71 Z" fill="url(#gl-teal)"/><rect x="90" y="75" width="20" height="18" rx="3.5" fill="url(#gl-sky)"/><rect x="18" y="95" width="20" height="18" rx="3.5" fill="url(#gl-royal)"/><rect x="66" y="95" width="20" height="18" rx="3.5" fill="#0B1526"/><path d="M90 97 C90 95.9 90.9 95 92 95 H108.5 C109.4 95 110 95.7 110 96.5 C110 97.2 109.6 97.9 109 98.5 L93.5 112.2 C92.5 113 90 112.6 90 111 Z" fill="url(#gl-royal)"/></svg></div>
            <div>
                <div class="brand-name">SIMAPEL</div>
                <div class="brand-sub">BLSDM Komdigi Yogyakarta</div>
            </div>
            <button type="button" class="mobile-nav-close" data-drawer-close="mobile-nav-drawer" aria-label="Tutup menu navigasi">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        @foreach ($navigation as $section)
            <div>
                <div class="nav-label">{{ $section['label'] }}</div>
                <nav class="nav" aria-label="{{ $section['label'] }}">
                    @foreach ($section['items'] as $item)
                        <a href="{{ $item['url'] }}" @class(['active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                            <span class="nav-icon" aria-hidden="true">{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>
        @endforeach

        <div class="sidebar-bottom">
            <div class="userbox">
                <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                <div>
                    <div class="user-name">{{ $user->name }}</div>
                    <div class="user-role">{{ $user->role->label() }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-10">
                @csrf
                <button type="submit" class="btn btn-outline w-full">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="mobile-nav-backdrop" data-drawer-backdrop="mobile-nav-drawer" data-drawer-close="mobile-nav-drawer" aria-hidden="true"></div>

    <div class="mainarea">
        <header class="topbar">
            <div class="topbar-primary">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" data-drawer-toggle="mobile-nav-drawer" aria-controls="mobile-nav-drawer" aria-expanded="false" aria-label="Buka menu navigasi">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                    </button>
                    <div class="topbar-titles">
                        <div class="top-title top-title-desktop">Sistem Informasi Pengelolaan Pelatihan</div>
                        <div class="top-meta top-meta-desktop">Wilayah kerja: DIY, Jawa Tengah, dan Bali</div>
                        <div class="top-title top-title-mobile">SIMAPEL</div>
                        <div class="top-meta top-meta-mobile">Pengelolaan Pelatihan</div>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="top-meta text-right topbar-desktop-meta">
                        {{ now()->translatedFormat('l, d F Y') }}<br><span class="text-accent">{{ $user->name }}</span>
                    </div>
                    <button type="button" class="theme-switch" role="switch" aria-checked="false" data-theme-toggle aria-label="Aktifkan Mode Terang" title="Aktifkan Mode Terang">
                        <span class="theme-switch-track" aria-hidden="true">
                            <svg class="theme-switch-icon sun" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                            <svg class="theme-switch-icon moon" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        </span>
                        <span class="theme-switch-thumb" aria-hidden="true"></span>
                    </button>
                </div>
            </div>
            <div class="topbar-mobile-strip">
                <span class="mobile-strip-date">{{ now()->translatedFormat('l, d F Y') }}</span>
                <span class="mobile-role-pill">{{ $user->name }}</span>
            </div>
        </header>

        <main class="content" id="konten" tabindex="-1">
            @include('partials.flash')
            @yield('content')
            <p class="footnote mt-30">SIMAPEL adalah sistem pendukung administrasi regional. Jadwal dan status pusat tetap mengacu pada sumber resmi; tautan bukti dicatat di sini tanpa menyalin dokumen sensitif.</p>
        </main>
    </div>
</div>
@auth
<div id="ai-assistant-widget" class="ai-widget" data-endpoint="{{ route('ai-assistant.ask') }}" data-csrf="{{ csrf_token() }}" data-user-id="{{ auth()->id() }}">
    <button type="button" id="ai-assistant-toggle" class="ai-fab" aria-expanded="false" aria-controls="ai-assistant-panel" aria-label="Asisten Jadwal SIMAPEL" title="Asisten Jadwal SIMAPEL">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
    </button>
    <section id="ai-assistant-panel" class="ai-panel" aria-label="Asisten Jadwal SIMAPEL" hidden>
        <div class="ai-panel-head">
            <span class="ai-avatar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="8" width="16" height="11" rx="3"></rect><path d="M12 8V5M9 13h.01M15 13h.01"></path></svg>
                <span class="ai-online-dot" aria-hidden="true"></span>
            </span>
            <div class="ai-head-text">
                <strong>Asisten Jadwal SIMAPEL</strong>
                <span class="ai-head-sub"><span class="ai-head-online">Online</span> &bull; AI Jadwal</span>
            </div>
            <div class="ai-head-actions">
                <button type="button" id="ai-assistant-expand" class="ai-close ai-expand" aria-label="Perluas panel" title="Perluas panel" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
                </button>
                <button type="button" id="ai-assistant-refresh" class="ai-close" aria-label="Muat ulang percakapan" title="Muat ulang percakapan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                </button>
                <button type="button" id="ai-assistant-close" class="ai-close" aria-label="Tutup asisten" title="Tutup asisten">&times;</button>
            </div>
        </div>
        <div class="ai-summary" id="ai-assistant-summary">
            <button type="button" class="ai-chip" data-ai-chip="trainings" data-ai-question="Daftar jadwal pelatihan aktif dan mendatang saat ini?"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg><span>Pelatihan<span data-ai-count="trainings"></span></span></button>
            <button type="button" class="ai-chip" data-ai-chip="conflicts" data-ai-question="Ada bentrok penugasan pada pelatihan aktif atau mendatang?"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg><span>Bentrok<span data-ai-count="conflicts"></span></span></button>
            <button type="button" class="ai-chip" data-ai-chip="documents" data-ai-question="Berkas belum selesai?"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg><span>Berkas<span data-ai-count="documents"></span></span></button>
            <button type="button" class="ai-chip" data-ai-chip="teams" data-ai-question="Ringkasan beban kerja per tim kerja aktif?"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg><span>Tim Kerja</span></button>
        </div>
        <div id="ai-assistant-messages" class="ai-messages" aria-live="polite">
            <div class="ai-row ai-row-bot">
                <span class="ai-mini-avatar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="8" width="16" height="11" rx="3"></rect><path d="M12 8V5M9 13h.01M15 13h.01"></path></svg></span>
                <div class="ai-col">
                    <span class="ai-meta">Asisten AI &bull; Baru saja</span>
                    <div class="ai-msg ai-msg-bot">Halo! Tanyakan jadwal pelatihan, berkas administrasi, atau penugasan pegawai SIMAPEL.</div>
                </div>
            </div>
        </div>
        <div class="ai-suggest" id="ai-assistant-suggest">
            <button type="button" class="ai-chip" data-ai-question="Berkas belum selesai?">Berkas belum selesai?</button>
            <button type="button" class="ai-chip" data-ai-question="Penugasan pegawai aktif?">Penugasan aktif?</button>
            <button type="button" class="ai-chip" data-ai-question="Pelatihan minggu ini?">Pelatihan minggu ini?</button>
        </div>
        <form id="ai-assistant-form" class="ai-form">
            <input type="text" id="ai-assistant-input" maxlength="300" placeholder="Tulis pertanyaan tentang jadwal, berkas, atau pegawai..." aria-label="Tulis pertanyaan untuk Asisten Jadwal SIMAPEL" autocomplete="off" required>
            <button type="submit" class="ai-send" id="ai-assistant-send" aria-label="Kirim pertanyaan" title="Kirim">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                <span class="ai-sr-only">Kirim</span>
            </button>
        </form>
    </section>
</div>
@endauth
</body>
</html>
