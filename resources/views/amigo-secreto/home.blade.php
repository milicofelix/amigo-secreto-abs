@extends('layouts.amigo-secreto')

@section('title', 'Amigo Secreto ABS')
@section('layout-class', 'as-groups-page as-landing-page')
@section('layout-brand', 'Amigo Secreto ABS')
@section('layout-logo')<span class="as-landing-brand-icon" aria-hidden="true">🎁</span>@endsection

@section('layout-nav-start')
    <a href="{{ route('home', absolute: false) }}" class="as-landing-nav-current" aria-current="page">Início</a>
    <a href="#recursos">Recursos</a>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/groups-list.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/amigo-secreto-home.css') }}?v=1">
@endpush

@section('content')
<svg class="as-groups-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="home-people" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3"/><path d="M3 21v-3a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v3m1-17a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5v2"/></symbol>
    <symbol id="home-gift" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8M12 8v12m0-12H8.5A2.5 2.5 0 1 1 11 5.5L12 8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5L12 8Z"/></symbol>
    <symbol id="home-chart" viewBox="0 0 24 24"><path d="M3 21h18M6 17v-5m6 5V8m6 9V4"/></symbol>
    <symbol id="home-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
    <symbol id="home-cart" viewBox="0 0 24 24"><path d="M3 4h2l2 11h11l3-8H6m3 13h.01m8 0h.01"/></symbol>
    <symbol id="home-house" viewBox="0 0 24 24"><path d="m3 11 9-8 9 8M5 10v11h14V10m-9 11v-6h4v6"/></symbol>
</svg>

@php($member = request()->attributes->get('pwa.participant'))

<section class="as-landing-hero" aria-labelledby="home-title">
    <div class="as-landing-intro">
        <h1 id="home-title">Organize seu <span>Amigo Secreto</span> em um só lugar</h1>
        <p>Reúna os participantes, faça o sorteio e acompanhe a troca de presentes pelo Amigo Secreto ABS.</p>
        <div class="as-landing-actions">
            @if ($member)
                <a href="{{ route('amigo.dashboard', $member->group_id, absolute: false) }}" class="as-groups-button as-groups-primary">
                    Abrir meu grupo <svg class="as-groups-icon" aria-hidden="true"><use href="#home-arrow"/></svg>
                </a>
                <a href="{{ route('pwa.participant', absolute: false) }}" class="as-groups-button">Meu Amigo Secreto</a>
            @else
                <a href="{{ route('pwa.participant', absolute: false) }}" class="as-groups-button as-groups-primary">
                    Entrar com meu convite <svg class="as-groups-icon" aria-hidden="true"><use href="#home-arrow"/></svg>
                </a>
                <a href="{{ route('login', absolute: false) }}" class="as-groups-button">Entrar como organizador</a>
            @endif
        </div>
        <x-pwa-install />
        <x-pwa-pending-sync :participant="$member" />
    </div>

    <figure class="as-landing-preview">
        <div class="as-landing-window" aria-hidden="true">
            <div class="as-landing-window-bar"><i></i><i></i><i></i></div>
            <div class="as-landing-window-body">
                <div class="as-landing-window-tools">
                    <span><svg class="as-groups-icon"><use href="#home-house"/></svg></span>
                    <span><svg class="as-groups-icon"><use href="#home-chart"/></svg></span>
                    <span><svg class="as-groups-icon"><use href="#home-people"/></svg></span>
                    <span><svg class="as-groups-icon"><use href="#home-gift"/></svg></span>
                </div>
                <div class="as-landing-window-main">
                    <strong class="as-landing-window-title">📊 Dashboard do grupo</strong>
                    <div class="as-landing-preview-stats">
                        <div><svg class="as-groups-icon"><use href="#home-people"/></svg><strong>10</strong><small>Participantes</small></div>
                        <div><svg class="as-groups-icon"><use href="#home-gift"/></svg><strong>7</strong><small>Listas de desejos</small></div>
                        <div><svg class="as-groups-icon"><use href="#home-cart"/></svg><strong>4</strong><small>Comprados</small></div>
                        <div><span>%</span><strong>80%</strong><small>Revelações</small></div>
                    </div>
                    <div class="as-landing-preview-charts">
                        <div class="as-landing-preview-bars"><span></span><span></span><span></span><span></span><span></span></div>
                        <div class="as-landing-preview-ring"><span></span></div>
                    </div>
                </div>
            </div>
        </div>
        <figcaption>Prévia do dashboard</figcaption>
    </figure>
</section>

<section class="as-landing-resources" id="recursos" aria-labelledby="home-resources">
    <h2 id="home-resources">Tudo para o seu <span>Amigo Secreto</span></h2>
    <ul>
        <li>
            <span class="as-landing-feature-icon"><svg class="as-groups-icon" aria-hidden="true"><use href="#home-people"/></svg></span>
            <div><h3>Grupos e participantes</h3><p>Organize os grupos por ano, envie convites e acompanhe as confirmações.</p></div>
        </li>
        <li>
            <span class="as-landing-feature-icon"><svg class="as-groups-icon" aria-hidden="true"><use href="#home-gift"/></svg></span>
            <div><h3>Sorteio e revelação</h3><p>Defina restrições e mantenha os pares em sigilo até a revelação coletiva.</p></div>
        </li>
        <li>
            <span class="as-landing-feature-icon"><svg class="as-groups-icon" aria-hidden="true"><use href="#home-chart"/></svg></span>
            <div><h3>Acompanhamento</h3><p>Veja quem consultou o resultado e acompanhe as listas de desejos e os presentes.</p></div>
        </li>
    </ul>
</section>
@endsection
