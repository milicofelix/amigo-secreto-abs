@php($member = request()->attributes->get('pwa.participant'))
@if ($member)
    <a href="{{ route('amigo.dashboard', $member->group_id, absolute: false) }}">Dashboard do grupo</a>
    <a href="{{ route('draw.show', $member->group_id, absolute: false) }}">Sorteio</a>
    <a href="{{ route('pwa.participant', absolute: false) }}" @if (request()->routeIs('pwa.participant')) aria-current="page" @endif>Meu Amigo Secreto</a>
@endif
@if (request()->attributes->has('participant.identity'))
    <a href="{{ route('participant.identity', absolute: false) }}">Minha conta</a>
@endif
