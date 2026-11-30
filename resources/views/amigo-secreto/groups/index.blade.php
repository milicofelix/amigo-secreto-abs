@extends('layouts.amigo-secreto')

@section('title', 'Grupos de Amigo Secreto')
@section('layout-class', 'as-groups-page')
@section('layout-brand', 'Amigo Secreto ABS')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/groups-list.css') }}?v=1">
@endpush

@section('content')
<svg class="as-groups-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="groups-people" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3"/><path d="M3 21v-3a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v3m1-17a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5v2"/></symbol>
    <symbol id="groups-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="groups-location" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    <symbol id="groups-eye" viewBox="0 0 24 24"><path d="M2 12s3.7-6 10-6 10 6 10 6-3.7 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/></symbol>
    <symbol id="groups-gift" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8M12 8v12m0-12H8.5A2.5 2.5 0 1 1 11 5.5L12 8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5L12 8Z"/></symbol>
    <symbol id="groups-settings" viewBox="0 0 24 24"><path d="m10 3-.6 2.4-2 .9-2.2-.8-2 3.4 1.8 1.7v2.8l-1.8 1.7 2 3.4 2.2-.8 2 .9L10 21h4l.6-2.4 2-.9 2.2.8 2-3.4-1.8-1.7v-2.8l1.8-1.7-2-3.4-2.2.8-2-.9L14 3Z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="groups-trash" viewBox="0 0 24 24"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></symbol>
    <symbol id="groups-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="groups-add" viewBox="0 0 24 24"><path d="M12 4v16M4 12h16"/></symbol>
</svg>

<section class="as-groups-hero" aria-labelledby="groups-title">
    <div>
        <h1 id="groups-title"><span aria-hidden="true">🎁</span> {{ $canConsultAllGroups ? 'Grupos de Amigo Secreto' : 'Meus Grupos de Amigo Secreto' }}</h1>
        <p>
            @if ($canConsultAllGroups)
                Consulta de grupos · {{ $selectedYear }}
            @else
                Conta de organização #{{ auth()->id() }} · {{ auth()->user()->email }}
            @endif
        </p>
        @can('create', \App\Models\AmigoSecreto\Group::class)
            <a href="{{ route('groups.create', ['year' => $selectedYear]) }}" class="as-groups-button as-groups-create">
                <svg class="as-groups-icon" aria-hidden="true"><use href="#groups-add"/></svg> Novo Grupo
            </a>
        @endcan
    </div>
    <img src="{{ asset('images/participant-gifts.webp') }}" alt="" width="640" height="427">
</section>

<div class="as-groups-list">
    @if (session('success'))
        <p class="as-groups-success" role="status">{{ session('success') }}</p>
    @endif

    @forelse ($groups as $group)
        <article class="as-group-card" aria-labelledby="group-card-{{ $group->id }}">
            <span class="as-group-card-icon"><svg class="as-groups-icon" aria-hidden="true"><use href="#groups-people"/></svg></span>
            <div class="as-group-card-content">
                <div class="as-group-card-title">
                    <h2 id="group-card-{{ $group->id }}">{{ $group->name }}</h2>
                    @if ($group->has_active_draw)
                        <span class="as-group-draw-status"><svg class="as-groups-icon" aria-hidden="true"><use href="#groups-check"/></svg> Realizado</span>
                    @endif
                </div>
                @if ($group->description)
                    <p class="as-group-description">{{ $group->description }}</p>
                @endif
                <dl class="as-group-details">
                    <div>
                        <svg class="as-groups-icon" aria-hidden="true"><use href="#groups-calendar"/></svg>
                        <dt>Data do evento:</dt>
                        <dd>{{ $group->event_date ?? 'não definida' }}</dd>
                    </div>
                    <div>
                        <svg class="as-groups-icon" aria-hidden="true"><use href="#groups-location"/></svg>
                        <dt>Local:</dt>
                        <dd>{{ $group->event_location ?? 'não informado' }}</dd>
                    </div>
                </dl>
                <div class="as-group-actions">
                    <a href="{{ route($canConsultAllGroups ? 'groups.show' : 'groups.edit', $group) }}" class="as-groups-button as-groups-primary">
                        <svg class="as-groups-icon" aria-hidden="true"><use href="{{ $canConsultAllGroups ? '#groups-eye' : '#groups-settings' }}"/></svg>
                        {{ $canConsultAllGroups ? 'Visualizar grupo' : 'Gerenciar' }}
                    </a>
                    @if ($group->has_active_draw)
                        <a href="{{ route('draw.show', $group) }}" class="as-groups-button">
                            <svg class="as-groups-icon" aria-hidden="true"><use href="#groups-eye"/></svg> Ver Resultado
                        </a>
                    @endif
                    @can('manage', $group)
                        <form method="POST" action="{{ route('groups.destroy', $group) }}"
                              onsubmit="return confirm('Excluir este grupo definitivamente? Os participantes, sorteios, resultados e conversas do grupo serão apagados.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="as-groups-button as-groups-delete">
                                <svg class="as-groups-icon" aria-hidden="true"><use href="#groups-trash"/></svg> Excluir grupo
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
            <svg class="as-group-watermark as-groups-icon" aria-hidden="true"><use href="#groups-gift"/></svg>
        </article>
    @empty
        <p class="as-group-card as-group-empty">{{ $canConsultAllGroups ? 'Nenhum grupo em '.$selectedYear.'.' : 'Nenhum grupo criado por esta conta em '.$selectedYear.'.' }}</p>
    @endforelse
</div>
@endsection
