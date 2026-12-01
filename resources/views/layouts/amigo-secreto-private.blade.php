<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'Amigo Secreto')</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa-icon-180.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/amigo-secreto-private.css') }}?v=4">
    @stack('head')
</head>
<body class="@yield('private-body-class')">
    <header>
        <a href="{{ route('home', absolute: false) }}" class="private-brand"><img src="{{ asset('images/amigo-secreto-logo.png') }}?v=2" width="36" height="36" alt=""> Amigo Secreto ABS</a>
        @if (request()->attributes->has('pwa.participant') || request()->attributes->has('participant.identity'))
            <nav aria-label="Navegação do participante"><x-amigo-secreto-participant-nav /></nav>
        @elseif (request()->routeIs('pwa.participant') && !request()->user())
            <a href="{{ route('login', absolute: false) }}">Entrar como organizador</a>
        @endif
    </header>
    <main>
        @yield('content')
    </main>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(@json(asset('service-worker.js'))).catch(() => {});
        }
    </script>
</body>
</html>
