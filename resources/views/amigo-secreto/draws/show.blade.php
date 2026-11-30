@extends('layouts.amigo-secreto')

@section('title', 'Resultado do Sorteio')
@section('layout-class', 'as-celebration-page draw-results-page')
@section('layout-brand', 'Amigo Secreto ABS')
@section('layout-logo')<span class="draw-brand-icon" aria-hidden="true">🎁</span>@endsection

@section('layout-role')
    @can('manage', $group)
        <span class="draw-role">Organizador</span>
    @endcan
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/amigo-secreto-celebration.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/draw-results.css') }}?v=2">
@endpush

@section('content')
    <x-amigo-secreto-celebration-hero title="Resultado do Sorteio" class="draw-hero">
        {{ $group->name }}
    </x-amigo-secreto-celebration-hero>

    <svg class="draw-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <symbol id="draw-person" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></symbol>
        <symbol id="draw-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
        <symbol id="draw-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="draw-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></symbol>
        <symbol id="draw-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
        <symbol id="draw-back" viewBox="0 0 24 24"><path d="m11 5-7 7 7 7M4 12h16"/></symbol>
    </svg>

    <section class="draw-results" aria-label="Resultado do grupo">
        @if(session('warning'))
            <p class="draw-notice draw-notice-warning" role="status">{{ session('warning') }}</p>
        @endif

        @if($draw)
            @php
                $revealAt = $draw->collectiveRevealAt();
            @endphp
            <p class="draw-notice">
                <svg class="draw-icon" aria-hidden="true"><use href="#draw-calendar"/></svg>
                @if($revealAt)
                    <span>Revelação coletiva em <time datetime="{{ $revealAt->toIso8601String() }}">{{ $revealAt->format('d/m/Y H:i') }}</time> ({{ $revealAt->getTimezone()->getName() }}).</span>
                @else
                    <span>A revelação coletiva ainda precisa ser agendada no grupo.</span>
                @endif
            </p>
            <ul class="draw-members" role="list">
                @foreach($draw->assignments as $assignment)
                    @php
                        $participant = $assignment->giver;
                        $revealedAt = $participant->first_revealed_at;
                    @endphp
                    <li class="draw-member">
                        <div class="draw-member-profile">
                            <span class="draw-avatar"><svg class="draw-icon" aria-hidden="true"><use href="#draw-person"/></svg></span>
                            <strong>{{ $participant->name }}</strong>
                        </div>

                        <div class="draw-member-actions">
                            @if($revealedAt)
                                <span class="draw-pill draw-pill-success">
                                    <svg class="draw-icon" aria-hidden="true"><use href="#draw-check"/></svg>
                                    Consultou em <time datetime="{{ $revealedAt->toIso8601String() }}">{{ $revealedAt->format('d/m/Y H:i') }}</time>
                                </span>
                            @else
                                <span class="draw-pill">
                                    <svg class="draw-icon" aria-hidden="true"><use href="#draw-clock"/></svg>
                                    Ainda não consultou o resultado
                                </span>
                            @endif

                            @can('manage', $group)
                                <a href="{{ route('participants.qr', [$group, $participant, 'origem' => 'sorteio']) }}" class="draw-button draw-button-outline"
                                   aria-label="Gerenciar convite de {{ $participant->name }}">
                                    <svg class="draw-icon" aria-hidden="true"><use href="#draw-mail"/></svg>
                                    Gerenciar convite
                                </a>
                            @endcan
                        </div>

                        @if($revealedAt)
                            <div class="draw-gift-status">
                                <label><input type="checkbox" disabled @checked($participant->shared_gift_idea)> Ideia de presente compartilhada</label>
                                <label><input type="checkbox" disabled @checked($participant->bought_gift)> Presente comprado</label>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <div class="draw-empty">
                <p>Nenhum sorteio foi realizado neste grupo.</p>
                @can('manage', $group)
                    <a href="{{ route('groups.edit', $group) }}" class="draw-button draw-button-outline">Gerenciar grupo e realizar sorteio</a>
                @endcan
            </div>
        @endif

        <div class="draw-summary">
            @if($draw)
                @php
                    $drawnAt = $draw->drawn_at ?? $draw->created_at;
                @endphp
                <p class="draw-pill draw-pill-success">
                    <svg class="draw-icon" aria-hidden="true"><use href="#draw-check"/></svg>
                    <span>Sorteio realizado @if($drawnAt) em <time datetime="{{ $drawnAt->toIso8601String() }}">{{ $drawnAt->format('d/m/Y H:i') }}</time>@endif</span>
                </p>
            @endif
            @can('manage', $group)
                <a href="{{ route('groups.index', ['year' => $group->eventYear()], absolute: false) }}" class="draw-button draw-button-primary">
                    <svg class="draw-icon" aria-hidden="true"><use href="#draw-back"/></svg>
                    Voltar aos grupos
                </a>
            @else
                <a href="{{ route('amigo.dashboard', $group, absolute: false) }}" class="draw-button draw-button-primary">
                    <svg class="draw-icon" aria-hidden="true"><use href="#draw-back"/></svg>
                    Voltar ao dashboard
                </a>
            @endcan
        </div>
    </section>
@endsection
