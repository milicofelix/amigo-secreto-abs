@extends('layouts.amigo-secreto')

<x-amigo-secreto-form-assets />

@unless ($hasCompletedDraw)
    @push('head')
        <script src="{{ asset('draw-progress.js') }}?v=1" defer></script>
        <script src="{{ asset('draw-check.js') }}?v=1" defer></script>
    @endpush
@endunless

@section('content')
<div class="as-form-page">
    <header class="as-page-heading">
        <div>
            <a class="as-back-link" href="{{ route('groups.index', ['year' => $group->eventYear()], absolute: false) }}">← Meus grupos</a>
            <p class="as-page-context">Gerenciar grupo</p>
            <h1>{{ $group->name }}</h1>
        </div>
        <span class="as-group-year">{{ $group->eventYear() }}</span>
    </header>

    @if(session('success'))
        <div class="bg-green-100 text-green-800 p-3 rounded mb-4" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 text-red-800 p-3 rounded mb-4">{{ session('error') }}</div>
    @endif
    @foreach (['roster', 'participant_id', 'cannot_draw_id', 'collective_reveal_at', 'collective_reveal_timezone', 'reason'] as $field)
        @error($field)
            <div class="bg-red-100 text-red-800 p-3 rounded mb-4" role="alert">{{ $message }}</div>
        @enderror
    @endforeach
    @if(session('participant_import_warning'))
        <div role="status" class="bg-yellow-100 text-yellow-900 p-3 rounded mb-4">
            {{ session('participant_import_warning') }}
        </div>
    @endif


    <section class="as-panel" aria-labelledby="group-participants">
        <div class="as-panel-heading">
            <div>
                <h2 id="group-participants">Participantes</h2>
                <p>{{ $group->participants->count() }} {{ $group->participants->count() === 1 ? 'pessoa cadastrada' : 'pessoas cadastradas' }}</p>
            </div>
            @if ($group->user_id === auth()->id() && !$hasCompletedDraw)
                <a href="{{ route('participants.import', $group) }}" class="as-button as-button-secondary">
                    Importar do ano anterior
                </a>
            @endif
        </div>

        @if (session('organizer_participation_status'))
            <p class="mt-3 text-green-700" role="status">{{ session('organizer_participation_status') }}</p>
        @endif
        @error('response')
            <p class="mt-3 as-field-error" role="alert">{{ $message }}</p>
        @enderror

        @if ($hasCompletedDraw)
            <p class="mb-4 text-sm text-gray-700">A lista fica bloqueada enquanto o sorteio estiver ativo. Os convites continuam disponíveis.</p>
        @else
            <form method="POST" action="{{ route('participants.store', $group) }}"
                  enctype="multipart/form-data" class="as-participant-form" aria-labelledby="add-participant-heading">
                @csrf
                <h3 id="add-participant-heading">Novo participante</h3>
                @include('amigo-secreto.participants._form')
                <div class="as-form-actions">
                    <button class="as-button" type="submit">Adicionar participante</button>
                </div>
            </form>
        @endif

        {{-- Tabela responsiva --}}
        <div class="as-list">
            <table class="as-participant-table">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th scope="col" class="p-2 border">Nome</th>
                        <th scope="col" class="p-2 border">E-mail</th>
                        <th scope="col" class="p-2 border">WhatsApp</th>
                        <th scope="col" class="p-2 border as-participant-actions-cell">Ações</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($group->participants as $p)
                    <tr>
                        <td data-label="Nome" class="p-2 border">
                            {{ $p->name }}
                            @if ($p->identity_id)
                                <small class="block text-green-700">Conta verificada</small>
                            @elseif ($group->participant_identity_required_at || $p->expected_identity_hash || $p->expected_identity_phone_hash)
                                <small class="block text-gray-600">{{ $p->hasActiveInvite() ? 'Aguardando confirmação do contato' : 'Aguardando convite individual' }}</small>
                            @endif
                            <small class="block {{ $p->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_CONFIRMED ? 'text-green-700' : 'text-gray-600' }}">{{ $p->participationLabel() }}</small>
                            @unless ($hasCompletedDraw)
                                <form method="POST" action="{{ route('participants.respond', [$group, $p], absolute: false) }}" class="as-participation-form as-field" data-track-changes>
                                    @csrf @method('PATCH')
                                    <select name="response" aria-label="Participação de {{ $p->name }}" required>
                                        <option value="" disabled @selected($p->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_PENDING)>Pendente</option>
                                        <option value="confirmed" @selected($p->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_CONFIRMED)>Vai participar</option>
                                        <option value="declined" @selected($p->participation_status === \App\Models\AmigoSecreto\Participant::PARTICIPATION_DECLINED)>Não vai participar</option>
                                    </select>
                                    <button type="submit" class="as-button as-button-secondary" aria-label="Salvar participação de {{ $p->name }}">Salvar</button>
                                </form>
                            @endunless
                        </td>
                        <td data-label="E-mail" class="p-2 border">{{ $p->masked_email }}</td>
                        <td data-label="WhatsApp" class="p-2 border">{{ $p->masked_whatsapp }}</td>
                        <td data-label="Ações" class="p-2 border as-participant-actions-cell">
                            <div class="as-participant-actions">
                                <a href="{{ route('participants.qr', [$group, $p], absolute: false) }}"
                                   class="as-row-action" title="Gerenciar convite" aria-label="Gerenciar convite de {{ $p->name }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                </a>
                                @unless ($hasCompletedDraw)
                                <a href="{{ route('participants.edit', [$group, $p]) }}"
                                   class="as-row-action" title="Editar participante" aria-label="Editar {{ $p->name }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 6 4 4M4 20l4-1 12-12a2.8 2.8 0 0 0-4-4L4 15l-1 5Z"/></svg>
                                </a>

                                <form action="{{ route('participants.destroy', [$group, $p]) }}"
                                    method="POST"
                                    onsubmit="return confirm('Remover participante?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="as-row-action as-row-action-danger" title="Remover participante" aria-label="Remover {{ $p->name }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5m4-5v5"/></svg>
                                    </button>
                                </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="as-empty-row"><td colspan="4">Nenhum participante cadastrado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

    </section>

    @if ($group->participant_identity_required_at)
        <section id="ingresso-no-grupo" class="as-panel">
            <h2 class="text-xl font-semibold">Ingresso no grupo</h2>
            <p>Os participantes confirmam o próprio contato antes do sorteio.</p>
            @if (session('join_status'))
                <p class="mt-2 text-green-700" role="status">{{ session('join_status') }}</p>
            @endif
            @if ($joinRequests !== null)
                @if ($group->join_invite_expires_at?->isFuture())
                    <p class="my-2 text-sm text-gray-700">Link reutilizável até <time datetime="{{ $group->join_invite_expires_at->toIso8601String() }}">{{ $group->join_invite_expires_at->format('d/m/Y H:i') }}</time>. Cada pessoa deve usar o próprio e-mail.</p>
                    <label for="group-invite">Link para solicitar ingresso</label>
                    <div data-copy-link>
                        <div class="flex flex-wrap gap-2">
                            <input id="group-invite" class="min-w-0 flex-1 basis-64 border rounded p-2" readonly
                                   value="{{ route('participant.identity').'#ingresso='.$group->join_invite_code }}">
                            <button type="button" class="as-button as-button-secondary whitespace-nowrap">Copiar link</button>
                        </div>
                        <p class="text-sm text-gray-700" role="status"></p>
                    </div>
                    <form class="mt-2" method="POST" action="{{ route('groups.join.destroy', $group, absolute: false) }}">
                        @csrf @method('DELETE')
                        <button class="text-red-700 underline">Revogar link geral</button>
                    </form>
                @else
                    @if ($group->join_invite_expires_at)
                        <p class="my-2 text-sm text-red-700" role="status">O link geral expirou. Gere outro para receber novas solicitações.</p>
                    @endif
                    <form class="mt-2" method="POST" action="{{ route('groups.join.store', $group, absolute: false) }}">
                        @csrf
                        <button class="rounded border border-indigo-600 px-3 py-2">Gerar link geral</button>
                    </form>
                @endif

                @foreach ($joinRequests as $joinRequest)
                    <form class="mt-3 flex flex-wrap items-center gap-3" method="POST"
                          action="{{ route('groups.join.approve', [$group, $joinRequest], absolute: false) }}">
                        @csrf
                        <span>{{ $joinRequest->name }} · {{ $joinRequest->identity->email ?? '+'.$joinRequest->identity->phone }}</span>
                        <button class="rounded bg-green-700 px-3 py-2 text-white">Aprovar ingresso</button>
                    </form>
                @endforeach
            @else
                <p class="mt-2 text-sm text-gray-700">As solicitações pelo link geral foram encerradas após o primeiro sorteio.</p>
            @endif
        </section>
    @endif

    <details class="as-panel" @if($errors->getBag('groupDetails')->any()) open @endif>
        <summary class="as-panel-summary">Dados e orçamento do grupo</summary>
        <form method="POST" action="{{ route('groups.update', $group, absolute: false) }}" class="as-details-form" data-track-changes>
            @csrf @method('PUT')
            @include('amigo-secreto.groups._form')
            <div class="as-form-actions">
                <button class="as-button" type="submit">Salvar dados do grupo</button>
            </div>
        </form>
    </details>

    {{-- Restrições --}}
    <section class="as-panel">
        <h2 class="mb-3">Restrições</h2>

        @if (!$hasCompletedDraw && $group->participants->count() >= 2)
            <form method="POST" action="{{ route('restrictions.store', $group) }}" class="as-restriction-form">
                @csrf
                <div class="as-field">
                    <label for="restriction-participant">Participante</label>
                    <select id="restriction-participant" name="participant_id" required>
                        <option value="">Selecione</option>
                        @foreach($group->participants as $p)
                            <option value="{{ $p->id }}" @selected(old('participant_id') == $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="as-field">
                    <label for="restriction-blocked">Não pode tirar</label>
                    <select id="restriction-blocked" name="cannot_draw_id" required>
                        <option value="">Selecione</option>
                        @foreach($group->participants as $p)
                            <option value="{{ $p->id }}" @selected(old('cannot_draw_id') == $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="as-button as-button-secondary" type="submit">Adicionar restrição</button>
            </form>
        @elseif (!$hasCompletedDraw)
            <p class="as-field-help">Adicione pelo menos dois participantes para cadastrar restrições.</p>
        @endif

        <ul class="list-disc pl-4 md:pl-6">
            @foreach($group->restrictions as $r)
                <li class="flex flex-col md:flex-row justify-between border-b py-1 gap-2">
                    <span>{{ $r->participant->name }} ❌ {{ $r->cannotDraw->name }}</span>

                    @unless ($hasCompletedDraw)
                    <form action="{{ route('restrictions.destroy', [$group, $r]) }}"
                          method="POST">
                        @csrf @method('DELETE')
                        <button class="text-red-600 hover:underline">
                            Remover
                        </button>
                    </form>
                    @endunless
                </li>
            @endforeach
        </ul>
    </section>


    <section class="as-panel">
        <h2 class="text-xl font-semibold mb-2">Revelação coletiva</h2>
        @php
            $revealAt = $activeDraw ? $activeDraw->collectiveRevealAt() : $group->collective_reveal_at?->setTimezone($group->collective_reveal_timezone ?? config('app.timezone'));
            $zones = ['America/Sao_Paulo' => 'Brasília', 'America/Manaus' => 'Manaus', 'America/Rio_Branco' => 'Rio Branco', 'UTC' => 'UTC'];
            $savedZone = $group->collective_reveal_timezone ?? config('app.timezone');
            $selectedZone = old('collective_reveal_timezone', $savedZone);
        @endphp
        @if ($revealAt)
            <p class="mb-3">Agendada para {{ $revealAt->format('d/m/Y H:i') }} ({{ $revealAt->getTimezone()->getName() }}).</p>
        @else
            <p class="mb-3">Defina quando o organizador poderá ver todos os pares.</p>
        @endif
        @if (!$hasCompletedDraw || !$revealAt)
            <form method="POST" action="{{ route('draw.schedule', $group) }}" class="flex flex-wrap items-end gap-3" data-track-changes>
                @csrf
                @method('PATCH')
                <label class="block" for="collective-reveal-at">
                    Data e hora
                    <input id="collective-reveal-at" type="datetime-local" name="collective_reveal_at" required
                           value="{{ old('collective_reveal_at', $revealAt?->format('Y-m-d\TH:i')) }}"
                           data-original-value="{{ $revealAt?->format('Y-m-d\TH:i') }}"
                           class="block border rounded p-2">
                </label>
                <label class="block" for="collective-reveal-timezone">
                    Fuso horário
                    <select id="collective-reveal-timezone" name="collective_reveal_timezone" required class="block border rounded p-2"
                            data-original-value="{{ $savedZone }}">
                        @foreach ($zones as $zone => $label)
                            <option value="{{ $zone }}" @selected($selectedZone === $zone)>{{ $label }}</option>
                        @endforeach
                        <optgroup label="Outros fusos">
                            @foreach (array_diff(DateTimeZone::listIdentifiers(), array_keys($zones)) as $zone)
                                <option value="{{ $zone }}" @selected($selectedZone === $zone)>{{ $zone }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </label>
                <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-white">Agendar revelação</button>
            </form>
        @endif
    </section>

    {{-- Sorteio --}}
    <div class="as-panel text-center" id="realizar-sorteio">
        <h2 class="text-xl font-semibold mb-3">{{ $hasCompletedDraw ? '🎲 Sorteio realizado' : '🎲 Realizar Sorteio' }}</h2>

        @if ($hasCompletedDraw)
            <a href="{{ route('draw.show', $group) }}"
               class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-semibold transition">
                👁️ Ver Resultado do Sorteio
            </a>
        @else
            <p class="mb-3">{{ $eligibleCount }} {{ $eligibleCount === 1 ? 'participante elegível' : 'participantes elegíveis' }} com presença confirmada.</p>
            @if ($pendingCount)
                <p class="mb-3 as-field-error">{{ $pendingCount }} {{ $pendingCount === 1 ? 'participação pendente' : 'participações pendentes' }}. Resolva na <a href="#group-participants" class="underline">lista de participantes</a> antes de sortear.</p>
            @elseif ($awaitingIdentityCount > 0)
                <p class="mb-3 as-field-error">Participantes confirmados ainda precisam verificar o contato pelo convite individual.</p>
            @elseif ($eligibleCount < 2)
                <p class="mb-3 as-field-error">São necessários pelo menos dois participantes elegíveis com presença confirmada.</p>
            @endif
            @if (session('draw_check_status'))
                <p class="mb-3 text-green-700" role="status">{{ session('draw_check_status') }}</p>
            @endif
            @if (session('draw_check_error'))
                <p class="mb-3 text-red-700" role="alert">{{ session('draw_check_error') }}</p>
            @endif
            <form id="draw-check" method="POST" action="{{ route('draw.check', $group, absolute: false) }}" class="mb-3">
                @csrf
                <button type="submit" class="as-button as-button-secondary" aria-haspopup="dialog" aria-controls="draw-check-dialog">Verificar viabilidade</button>
            </form>
            @include('amigo-secreto.draws.check')
            <form id="draw-submit" action="{{ route('draw.store', $group, absolute: false) }}" method="POST">
                @csrf
                <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded text-lg w-full md:w-auto" @disabled($pendingCount || $awaitingIdentityCount > 0 || $eligibleCount < 2)>
                    Sortear Amigo Secreto
                </button>
            </form>
            @include('amigo-secreto.draws.confirm')
        @endif
        @if ($activeDraw && !$activeDraw->canRevealCollectively())
            <details class="mt-5 border-t pt-4 text-left">
                <summary class="cursor-pointer font-semibold text-red-700">Cancelar sorteio</summary>
                <p class="my-2 text-sm text-gray-700">O resultado individual deixará de aparecer e os registros de presente deste sorteio serão reiniciados.</p>
                <form method="POST" action="{{ route('draw.cancel', $group) }}"
                      onsubmit="return confirm('Cancelar o sorteio atual?')">
                    @csrf
                    <label class="block" for="draw-cancel-reason">Motivo do cancelamento</label>
                    <textarea id="draw-cancel-reason" name="reason" maxlength="500" required rows="2"
                              class="block w-full border rounded p-2 mb-3">{{ old('reason') }}</textarea>
                    <button class="rounded bg-red-700 px-4 py-2 text-white">Confirmar cancelamento</button>
                </form>
            </details>
        @endif
    </div>

    @include('amigo-secreto.draws.history')
</div>
@endsection
