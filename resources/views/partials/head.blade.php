<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="application-name" content="{{ config('app.name') }}">
<meta name="description" content="Sistem Informasi Pengelolaan Pelatihan untuk BLSDM Komdigi Yogyakarta.">
<meta name="theme-color" content="#0B1526">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="SIMAPEL">
<link rel="manifest" href="{{ asset('manifest.json') }}?v=20261224-pwa-cred" crossorigin="use-credentials">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/simapel-apple-touch.png') }}?v=20261224-pwa-icon">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/simapel-favicon-192.png') }}?v=20261224-tab-icon-trans">
<script src="{{ asset('js/pwa-register.js') }}?v=20261224-pwa-icon" defer></script>
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', config('app.name')) · {{ config('app.name') }}</title>
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=20261224-favicon-frameless">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=20261224-favicon-frameless">
<link rel="stylesheet" href="{{ \App\View\Asset::url('css/simapel.css') }}&v=20261227-ai-assistant-v2">
<script src="{{ \App\View\Asset::url('js/simapel.js') }}&v=20261227-ai-assistant-v2" defer></script>
