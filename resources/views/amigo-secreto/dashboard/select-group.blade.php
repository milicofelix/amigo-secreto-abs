@extends('layouts.amigo-secreto')

@section('title', 'Escolha um grupo')
@section('layout-class', 'as-groups-page as-dashboard-picker')
@section('layout-brand', 'Amigo Secreto ABS')

@section('group-year-filter-icon')
    <svg class="as-groups-icon" aria-hidden="true"><use href="#picker-calendar"/></svg>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/groups-list.css') }}?v=2">
@endpush

@section('content')
<svg class="as-groups-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="picker-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-14 4h1m4 0h1m4 0h1M7 17h1m4 0h1"/></symbol>
    <symbol id="picker-people" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3"/><path d="M3 21v-3a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v3m1-17a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5v2"/></symbol>
    <symbol id="picker-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="picker-forward" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></symbol>
</svg>

<section class="as-groups-hero as-picker-hero" aria-labelledby="picker-title">
    <div>
        <h1 id="picker-title"><span class="as-picker-heading-icon" aria-hidden="true">📊</span> Escolha um grupo</h1>
        <p>Selecione um grupo para acompanhar o sorteio e a participação.</p>
        <a class="as-picker-portal" href="{{ route('pwa.participant') }}">Meu Amigo Secreto</a>
    </div>
</section>

<div class="as-groups-list as-picker-list">
    <x-pwa-install />
    <x-pwa-pending-sync :participant="request()->attributes->get('pwa.participant')" />

    @forelse ($groups as $group)
        <a href="{{ route('amigo.dashboard', $group) }}" class="as-group-card as-picker-card" aria-labelledby="picker-action-{{ $group->id }} picker-group-{{ $group->id }}">
            <span class="as-group-card-icon" aria-hidden="true">🎁</span>
            <div class="as-group-card-content">
                <div class="as-group-card-title"><h2 id="picker-group-{{ $group->id }}">{{ $group->name }}</h2></div>
                <div class="as-picker-details">
                    <span>
                        <svg class="as-groups-icon" aria-hidden="true"><use href="#picker-people"/></svg>
                        {{ $group->participants_count }} {{ $group->participants_count === 1 ? 'participante' : 'participantes' }}
                    </span>
                    @if ($group->has_active_draw)
                        <span class="as-group-draw-status"><svg class="as-groups-icon" aria-hidden="true"><use href="#picker-check"/></svg> Sorteio realizado</span>
                    @endif
                </div>
            </div>
            <span class="as-groups-button as-groups-primary as-picker-action" id="picker-action-{{ $group->id }}">
                Acessar grupo <svg class="as-groups-icon" aria-hidden="true"><use href="#picker-forward"/></svg>
            </span>
        </a>
    @empty
        <div class="as-group-card as-group-empty as-picker-empty">
            <p>Nenhum grupo em {{ $selectedYear }}.</p>
            @can('create', \App\Models\AmigoSecreto\Group::class)
                <a href="{{ route('groups.create', ['year' => $selectedYear]) }}" class="as-groups-button as-groups-primary">Criar grupo</a>
            @endcan
        </div>
    @endforelse
</div>
@endsection
