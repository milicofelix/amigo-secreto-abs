@extends('layouts.amigo-secreto')

@section('title', 'Dashboard — '.$group->name)
@section('layout-class', 'as-groups-page as-dashboard-page')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/groups-list.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/group-dashboard.css') }}?v=1">
@endpush

@section('content')
@php
    $stats = [
        ['people', '👥', 'Participantes', $participants],
        ['revealed', '🎉', $participants > 0 && $notRevealed === 0 ? 'Todos revelaram!' : 'Já revelaram', $revealed],
        ['progress', '☑️', '% Revelação', $percent.'%'],
        ['wishlist', '🎁', 'Lista de desejos feita', $giftIdeaPosted],
        ['bought', '🛒', 'Comprado', $giftBought],
    ];
    $activities = [
        ['reveals', '⏱️', 'Últimos que revelaram', $latestReveals, 'first_revealed_at', 'Nenhuma revelação ainda.'],
        ['wishlist', '🎀', 'Últimos que postaram lista de desejos', $latestGiftIdeas, 'shared_gift_idea_at', 'Ninguém atualizou ainda.'],
        ['bought', '🛒', 'Últimos que compraram', $latestBoughtGifts, 'bought_gift_at', 'Ainda ninguém informou a compra.'],
    ];
    $boughtPercent = $participants > 0 ? round(100 * $giftBought / $participants, 1) : 0;
@endphp

<div class="as-dashboard-heading">
    @can('access-organizer')
        <a class="as-dashboard-back" href="{{ route('groups.index', ['year' => $group->eventYear()]) }}">← Voltar aos grupos</a>
    @else
        <a class="as-dashboard-back" href="{{ route('pwa.participant') }}">← Voltar ao meu acesso</a>
    @endcan
    <h1><span aria-hidden="true">📊</span> <span class="as-dashboard-emphasis">Dashboard</span> — {{ $group->name }}</h1>
    <p>Acompanhe o andamento e as principais informações do seu grupo.</p>
</div>

<dl class="as-dashboard-stats" aria-label="Indicadores do grupo">
    @foreach ($stats as [$style, $icon, $label, $value])
        <div class="as-dashboard-stat as-dashboard-stat-{{ $style }}">
            <dt><span aria-hidden="true">{{ $icon }}</span> {{ $label }}</dt>
            <dd>{{ $value }}</dd>
        </div>
    @endforeach
</dl>

<div class="as-dashboard-activity">
    @foreach ($activities as [$style, $icon, $title, $items, $dateField, $emptyText])
        <section class="as-dashboard-panel as-dashboard-activity-{{ $style }}" aria-labelledby="dashboard-activity-{{ $style }}">
            <h2 id="dashboard-activity-{{ $style }}"><span aria-hidden="true">{{ $icon }}</span> {{ $title }}</h2>
            @if ($items->isEmpty())
                <p class="as-dashboard-empty">{{ $emptyText }}</p>
            @else
                <ul class="as-dashboard-recent">
                    @foreach ($items as $item)
                        @php($date = $item->{$dateField} ? \Illuminate\Support\Carbon::parse($item->{$dateField}) : null)
                        <li>
                            <strong>{{ $item->name }}</strong>
                            @if ($date)
                                <time datetime="{{ $date->toIso8601String() }}"><span aria-hidden="true">📅</span> {{ $date->format('d/m H:i') }}</time>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
</div>

<section class="as-dashboard-panel" aria-labelledby="dashboard-members">
    <h2 id="dashboard-members"><span aria-hidden="true">👥</span> Participantes do grupo</h2>
    @if ($members->isEmpty())
        <p class="as-dashboard-empty">Este grupo ainda não tem participantes.</p>
    @else
        <ul class="as-dashboard-members">
            @foreach ($members as $listedMember)
                <li>{{ $listedMember->name }}</li>
            @endforeach
        </ul>
    @endif
</section>

<div class="as-dashboard-controls">
    <div class="as-dashboard-actions">
        <a class="as-dashboard-action as-dashboard-action-result" href="{{ route('draw.show', $group) }}">
            <span aria-hidden="true">🎁</span> Ver Sorteio
        </a>
        <a class="as-dashboard-action as-dashboard-action-reveals" href="{{ route('reveal.list', $group) }}">
            <span aria-hidden="true">👀</span> Ver Revelações
        </a>
        @can('manage', $group)
            @if ($canDrawStarter)
                <a class="as-dashboard-action as-dashboard-action-wheel" href="{{ route('dashboard.start-draw', $group) }}">
                    <span aria-hidden="true">🎉</span> Sortear quem começa
                </a>
            @endif
        @endcan
    </div>
    @can('manage', $group)
        @unless ($canDrawStarter)
            <p>A roleta é liberada depois que todos os participantes do sorteio consultarem seus resultados.</p>
        @endunless
    @endcan
    <p><span aria-hidden="true">📅</span> Os dados são atualizados ao carregar a página.</p>
</div>

<div class="as-dashboard-charts">
    <figure class="as-dashboard-panel" aria-labelledby="dashboard-reveals-chart">
        <h2 id="dashboard-reveals-chart"><span aria-hidden="true">📊</span> Progresso das Revelações</h2>
        <div class="as-dashboard-chart as-dashboard-chart-reveals" @if (!$participants) data-empty @endif style="--chart-progress: {{ $percent }}%;" aria-hidden="true"><strong>{{ $percent }}%</strong></div>
        <figcaption>
            <ul class="as-dashboard-legend">
                <li><span class="as-dashboard-key as-dashboard-key-revealed"></span> Já revelaram ({{ $revealed }})</li>
                <li><span class="as-dashboard-key as-dashboard-key-unrevealed"></span> Não revelaram ({{ $notRevealed }})</li>
            </ul>
        </figcaption>
    </figure>
    <figure class="as-dashboard-panel" aria-labelledby="dashboard-gifts-chart">
        <h2 id="dashboard-gifts-chart"><span aria-hidden="true">🎁</span> Status dos Presentes</h2>
        <div class="as-dashboard-chart as-dashboard-chart-gifts" @if (!$participants) data-empty @endif style="--chart-progress: {{ $boughtPercent }}%;">
            <div><strong>{{ $boughtPercent }}%</strong><span>Comprados</span></div>
        </div>
        <figcaption>
            <ul class="as-dashboard-legend">
                <li><span class="as-dashboard-key as-dashboard-key-pending"></span> Ainda não compraram ({{ $participants - $giftBought }})</li>
                <li><span class="as-dashboard-key as-dashboard-key-bought"></span> Já compraram o presente ({{ $giftBought }})</li>
            </ul>
        </figcaption>
    </figure>
</div>
@endsection
