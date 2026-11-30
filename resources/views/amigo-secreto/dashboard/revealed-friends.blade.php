@extends('layouts.amigo-secreto')

@section('title', 'Amigos revelados — '.$group->name)
@section('layout-class', 'as-groups-page as-revealed-page')
@section('layout-logo')<span class="as-revealed-brand-icon" aria-hidden="true">🎁</span>@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/groups-list.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/revealed-friends.css') }}?v=1">
@endpush

@section('content')
<section class="as-revealed-hero" aria-labelledby="revealed-title">
    <span class="as-revealed-hero-icon" aria-hidden="true">🎁</span>
    <div>
        <h1 id="revealed-title">Amigos revelados — {{ $group->name }}</h1>
        @if ($results->isNotEmpty())
            <p>Confira abaixo os pares revelados deste grupo.</p>
            <span class="as-revealed-count"><span aria-hidden="true">👥</span> {{ $results->count() }} {{ $results->count() === 1 ? 'par revelado' : 'pares revelados' }}</span>
        @endif
    </div>
    <img src="{{ asset('images/participant-gifts.webp') }}" width="640" height="427" alt="">
</section>

@if ($results->isEmpty())
    <p class="as-revealed-card as-revealed-empty">Nenhum amigo secreto foi revelado ainda.</p>
@else
    <ul class="as-revealed-card as-revealed-pairs" role="list" aria-label="Pares revelados do grupo">
        @foreach ($results as $row)
            <li class="as-revealed-pair">
                <div class="as-revealed-person as-revealed-giver">
                    <span class="as-revealed-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($row->giver_name), 0, 1)) }}</span>
                    <div><span class="as-revealed-label">Quem tirou</span><strong>{{ $row->giver_name }}</strong></div>
                </div>

                <span class="as-revealed-connector" aria-hidden="true">🎁</span>

                <div class="as-revealed-person as-revealed-receiver">
                    <span class="as-revealed-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($row->receiver_name), 0, 1)) }}</span>
                    <div><span class="as-revealed-label">Quem foi tirado</span><strong>{{ $row->receiver_name }}</strong></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif

<a href="{{ route('amigo.dashboard', $group, absolute: false) }}" class="as-groups-button as-groups-primary as-revealed-back">
    ← Voltar ao dashboard
</a>
@endsection
