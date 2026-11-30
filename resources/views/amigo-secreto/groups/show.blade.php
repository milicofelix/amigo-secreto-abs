@extends('layouts.amigo-secreto')

@section('title', 'Consulta do grupo — '.$group->name)
@section('layout-class', 'super-groups-page as-group-consultation')
@section('layout-logo')<span class="super-groups-brand" aria-hidden="true">🎁</span>@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/super-admin-groups.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/group-consultation.css') }}?v=1">
@endpush

@section('content')
<svg class="super-groups-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="consultation-people" viewBox="0 0 24 24"><circle cx="12" cy="7" r="3"/><path d="M6 21v-2a6 6 0 0 1 12 0v2M5 5a2.5 2.5 0 1 0 0 5m-3 7a4 4 0 0 1 3-4m14-8a2.5 2.5 0 1 1 0 5m3 7a4 4 0 0 0-3-4"/></symbol>
    <symbol id="consultation-person" viewBox="0 0 24 24"><circle cx="12" cy="7" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></symbol>
    <symbol id="consultation-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="consultation-location" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    <symbol id="consultation-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="consultation-dashboard" viewBox="0 0 24 24"><path d="M4 21v-7m5 7V9m5 12V5m5 16V2"/></symbol>
    <symbol id="consultation-result" viewBox="0 0 24 24"><path d="M12 5H5v14h14v-7M14 3h7v7m0-7L10 14"/></symbol>
</svg>

<div class="as-consultation-content">
    <a class="as-consultation-back" href="{{ route('groups.index', ['year' => $group->eventYear()]) }}">← Voltar aos grupos</a>

    <section class="super-groups-card as-consultation-hero" aria-labelledby="group-name">
        <div class="as-consultation-summary">
            <p class="as-consultation-context">Modo de consulta · {{ $group->eventYear() }}</p>
            <h1 id="group-name">{{ $group->name }}</h1>
            @if ($group->description)
                <p class="as-consultation-description">{{ $group->description }}</p>
            @endif
            <div class="as-consultation-details">
                <dl>
                    <div>
                        <dt><span class="super-groups-tile" aria-hidden="true"><svg class="super-groups-icon"><use href="#consultation-calendar"/></svg></span> Data do evento</dt>
                        <dd>
                            @if ($group->event_date)
                                <time datetime="{{ $group->event_date }}">{{ $group->event_date }}</time>
                            @else
                                A definir
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt><span class="super-groups-tile" aria-hidden="true"><svg class="super-groups-icon"><use href="#consultation-location"/></svg></span> Local</dt>
                        <dd>{{ $group->event_location ?? 'A definir' }}</dd>
                    </div>
                </dl>
                <span class="super-groups-pill {{ $hasActiveDraw ? 'super-groups-pill-done' : 'super-groups-pill-pending' }}">
                    @if ($hasActiveDraw)
                        <svg class="super-groups-icon" aria-hidden="true"><use href="#consultation-check"/></svg> Sorteio realizado
                    @else
                        Sorteio pendente
                    @endif
                </span>
            </div>
            <div class="as-consultation-actions">
                <a class="as-consultation-dashboard" href="{{ route('amigo.dashboard', $group) }}"><svg class="super-groups-icon" aria-hidden="true"><use href="#consultation-dashboard"/></svg> Ver dashboard</a>
                @if ($hasActiveDraw)
                    <a href="{{ route('draw.show', $group) }}"><svg class="super-groups-icon" aria-hidden="true"><use href="#consultation-result"/></svg> Ver acompanhamento do sorteio</a>
                @endif
            </div>
        </div>
        <img src="{{ asset('images/participant-gifts.webp') }}" width="640" height="427" alt="">
    </section>

    <section class="super-groups-card as-consultation-roster" aria-labelledby="group-participants">
        <h2 id="group-participants"><span class="super-groups-tile" aria-hidden="true"><svg class="super-groups-icon"><use href="#consultation-people"/></svg></span> Participantes ({{ $participants->count() }})</h2>
        @if ($participants->isEmpty())
            <p>Nenhum participante cadastrado.</p>
        @else
            <ul class="as-consultation-members" role="list" style="--consultation-rows: {{ (int) ceil($participants->count() / 2) }}">
                @foreach ($participants as $participant)
                    <li>
                        <div><svg class="super-groups-icon" aria-hidden="true"><use href="#consultation-person"/></svg> <strong>{{ $participant->name }}</strong></div>
                        <span @class([
                            'super-groups-pill',
                            'super-groups-pill-done' => $participant->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_CONFIRMED,
                            'as-consultation-declined' => $participant->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_DECLINED,
                            'super-groups-pill-pending' => $participant->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_PENDING,
                        ])>
                            @if ($participant->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_CONFIRMED)
                                <svg class="super-groups-icon" aria-hidden="true"><use href="#consultation-check"/></svg>
                            @endif
                            {{ $participant->participationLabel() }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
