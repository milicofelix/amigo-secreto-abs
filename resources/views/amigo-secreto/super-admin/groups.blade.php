@extends('layouts.amigo-secreto')

@section('title', 'Super Admin · Grupos')
@section('layout-class', 'super-groups-page')
@section('layout-brand', 'Amigo Secreto ABS')
@section('layout-logo')<span class="super-groups-brand" aria-hidden="true">🎁</span>@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/super-admin-groups.css') }}?v=1">
@endpush

@section('content')
<svg class="super-groups-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="sg-people" viewBox="0 0 24 24"><circle cx="12" cy="7" r="3"/><path d="M6 21v-2a6 6 0 0 1 12 0v2M5 5a2.5 2.5 0 1 0 0 5m-3 7a4 4 0 0 1 3-4m14-8a2.5 2.5 0 1 1 0 5m3 7a4 4 0 0 0-3-4"/></symbol>
    <symbol id="sg-person" viewBox="0 0 24 24"><circle cx="12" cy="7" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></symbol>
    <symbol id="sg-mail" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></symbol>
    <symbol id="sg-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="sg-ticket" viewBox="0 0 24 24"><path d="M3 5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6V5Zm9 3v1m0 3v1m0 3v1"/></symbol>
    <symbol id="sg-filter" viewBox="0 0 24 24"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4Z"/></symbol>
    <symbol id="sg-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="sg-document" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Zm0 0v6h6M8 13h8m-8 4h6"/></symbol>
    <symbol id="sg-history" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="18" rx="3"/><path d="M9 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1M9 9h6m-7 7 2 2 5-5"/></symbol>
</svg>
<div class="super-groups">
    <section class="super-groups-card" aria-labelledby="super-groups-title">
        <header class="super-groups-hero">
            <span class="super-groups-tile" aria-hidden="true"><svg class="super-groups-icon"><use href="#sg-people"/></svg></span>
            <div class="super-groups-intro">
                <h1 id="super-groups-title">Todos os grupos</h1>
                <p>Painel de consulta do Super Admin.</p>
                <a class="super-groups-request" href="{{ route('super-admin.organizer-requests.index', absolute: false) }}">
                    <svg class="super-groups-icon" aria-hidden="true"><use href="#sg-mail"/></svg>Solicitações de organizador
                </a>
            </div>
            <img src="{{ asset('images/participant-gifts.webp') }}" alt="" width="640" height="427" fetchpriority="high">
        </header>

        @if ($errors->any())
            <p role="alert" class="super-groups-error">Confira os filtros e tente novamente.</p>
        @endif

        <form method="GET" action="{{ route('super-admin.groups', absolute: false) }}"
              class="super-groups-filters">
            <div>
                <label for="global-year"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-calendar"/></svg>Ano</label>
                <select id="global-year" name="year">
                    <option value="">Todos</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected((string) ($filters['year'] ?? '') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="global-creator"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-person"/></svg>Criador</label>
                <select id="global-creator" name="creator">
                    <option value="">Todos</option>
                    <option value="unassigned" @selected(($filters['creator'] ?? '') === 'unassigned')>Sem vínculo</option>
                    @foreach ($creators as $creator)
                        <option value="{{ $creator->id }}" @selected(($filters['creator'] ?? '') === (string) $creator->id)>
                            {{ $creator->name }} (#{{ $creator->id }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="global-draw"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-ticket"/></svg>Situação do sorteio</label>
                <select id="global-draw" name="draw">
                    <option value="">Todas</option>
                    <option value="pending" @selected(($filters['draw'] ?? '') === 'pending')>Pendente</option>
                    <option value="completed" @selected(($filters['draw'] ?? '') === 'completed')>Realizado</option>
                </select>
            </div>
            <div class="super-groups-filter-actions">
                <button type="submit"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-filter"/></svg>Filtrar</button>
                @if (array_filter($filters))
                    <a href="{{ route('super-admin.groups', absolute: false) }}">Limpar filtros</a>
                @endif
            </div>
        </form>

        <p class="super-groups-count">{{ $groups->total() }} {{ $groups->total() === 1 ? 'grupo encontrado' : 'grupos encontrados' }}</p>
        <div class="super-groups-table" role="region" aria-label="Lista de grupos" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-people"/></svg>Grupo</th>
                        <th scope="col"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-calendar"/></svg>Ano</th>
                        <th scope="col"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-person"/></svg>Criador</th>
                        <th scope="col"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-people"/></svg>Participantes</th>
                        <th scope="col"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-ticket"/></svg>Sorteio</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $listedGroup)
                        <tr>
                            <td>
                                <a class="font-semibold text-indigo-700 underline" href="{{ route('groups.show', $listedGroup, absolute: false) }}">{{ $listedGroup->name }}</a>
                                <span class="super-groups-id">#{{ $listedGroup->id }}</span>
                            </td>
                            <td>{{ $listedGroup->eventYear() }}</td>
                            <td>
                                @if ($listedGroup->user)
                                    {{ $listedGroup->user->name }} <span class="super-groups-id">#{{ $listedGroup->user->id }}</span>
                                @else
                                    <span class="super-groups-pill super-groups-pill-pending">Sem vínculo</span>
                                @endif
                            </td>
                            <td>{{ $listedGroup->participants_count }}</td>
                            <td>
                                @if ($listedGroup->has_completed_draw)
                                    <span class="super-groups-pill super-groups-pill-done"><svg class="super-groups-icon" aria-hidden="true"><use href="#sg-check"/></svg>Realizado</span>
                                @else
                                    <span class="super-groups-pill super-groups-pill-pending">Pendente</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Nenhum grupo encontrado para os filtros escolhidos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($groups->hasPages())<div class="super-groups-pagination">{{ $groups->links() }}</div>@endif
    </section>

    <section class="super-groups-card super-groups-history" aria-labelledby="super-history-title">
        <div class="super-groups-history-heading">
            <span class="super-groups-tile" aria-hidden="true"><svg class="super-groups-icon"><use href="#sg-document"/></svg></span>
            <h2 id="super-history-title">Histórico de confirmação de criadores</h2>
        </div>
        @if ($confirmations->isEmpty())
            <div class="super-groups-history-empty">
                <svg class="super-groups-icon" aria-hidden="true"><use href="#sg-history"/></svg>
                <strong>Nenhuma confirmação registrada</strong>
                <p>O histórico mostra as confirmações feitas desde a sua ativação.</p>
            </div>
        @else
            <ul class="super-groups-history-list">
            @foreach ($confirmations as $confirmation)
                <li>
                    <strong>{{ $confirmation->group_name }}</strong> · {{ $confirmation->creator_name }}
                    <span>{{ \Illuminate\Support\Carbon::parse($confirmation->confirmed_at)->format('d/m/Y H:i') }}</span>
                </li>
            @endforeach
            </ul>
        @endif
        @if ($confirmations->hasPages())<div class="super-groups-pagination">{{ $confirmations->links() }}</div>@endif
    </section>
</div>
@endsection
