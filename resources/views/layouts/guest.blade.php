<!doctype html>
<html lang="id" data-theme="{{ ($_COOKIE['simapel_theme'] ?? 'dark') === 'light' ? 'light' : 'dark' }}">
<head>
    @include('partials.head')
</head>
<body>
    <button type="button" class="theme-switch theme-switch-guest" role="switch" aria-checked="false" data-theme-toggle aria-label="Aktifkan Mode Terang" title="Aktifkan Mode Terang">
        <span class="theme-switch-track" aria-hidden="true">
            <svg class="theme-switch-icon sun" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            <svg class="theme-switch-icon moon" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </span>
        <span class="theme-switch-thumb" aria-hidden="true"></span>
    </button>
    @yield('content')
</body>
</html>
