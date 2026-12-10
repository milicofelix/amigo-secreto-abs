@extends('layouts.amigo-secreto-private')

@section('title', 'Convite do participante')
@section('private-body-class', 'as-celebration-page participant-invite-page')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/amigo-secreto-celebration.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/participant-invite.css') }}?v=1">
    <script src="{{ asset('amigo-secreto-forms.js') }}?v=5" defer></script>
@endpush

@section('content')
<svg class="invite-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="invite-gift" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8M12 8v12m0-12H8.5A2.5 2.5 0 1 1 11 5.5L12 8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5L12 8Z"/></symbol>
    <symbol id="invite-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="invite-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="invite-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></symbol>
    <symbol id="invite-link-icon" viewBox="0 0 24 24"><path d="m10 13 4-4m-6 7-1 1a4 4 0 0 1-6-5l5-5a4 4 0 0 1 6 0m4 1 1-1a4 4 0 0 1 6 5l-5 5a4 4 0 0 1-6 0" transform="translate(2 -1) scale(.84 1)"/></symbol>
    <symbol id="invite-code-icon" viewBox="0 0 24 24"><path d="m8 7-5 5 5 5m8-10 5 5-5 5m-3-14-2 18"/></symbol>
    <symbol id="invite-copy" viewBox="0 0 24 24"><rect x="8" y="7" width="12" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12"/></symbol>
    <symbol id="invite-qr" viewBox="0 0 24 24"><path d="M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h3m4 0v3m-7 1v3m4-2h3m-3 2h.01"/></symbol>
    <symbol id="invite-download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></symbol>
    <symbol id="invite-renew" viewBox="0 0 24 24"><path d="M4 11a8 8 0 0 1 14-5l2 2m0-5v5h-5m5 5a8 8 0 0 1-14 5l-2-2m0 5v-5h5"/></symbol>
    <symbol id="invite-remove" viewBox="0 0 24 24"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></symbol>
    <symbol id="invite-whatsapp" viewBox="0 0 24 24"><path d="M4.2 17.6 3 21l3.7-1A9 9 0 1 0 4.2 17.6Z"/><path d="M9 8c-.8 0-1.2.7-1 1.6a8.2 8.2 0 0 0 6.1 6c1 .2 1.7-.4 1.9-1.1l.1-.4-2.3-1.2-.9.8a5.5 5.5 0 0 1-2.9-2.9l.8-.9L9.7 8Z" fill="currentColor" stroke="none"/></symbol>
</svg>
<div class="invite-decoration" aria-hidden="true"><img src="{{ asset('images/participant-gifts.webp') }}" alt="" width="640" height="427"></div>

<section class="card invite-card" aria-labelledby="invite-title">
    <div class="invite-heading">
        <span class="invite-tile"><svg class="invite-icon" aria-hidden="true"><use href="#invite-gift"/></svg></span>
        <div>
            <h1 id="invite-title">Convite de {{ $participant->name }}</h1>
            <p>{{ $group->name }}</p>
        </div>
    </div>

    @error('invite')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror

    @if (session('invite_status') && !$qr)
        <p class="notice" role="status">{{ session('invite_status') }}</p>
    @endif

    @if ($participant->identity_id)
        <p>{{ $assistedPhone ? 'Participação vinculada ao celular.' : 'Conta verificada e participação vinculada.' }}</p>
        @if ($participant->identity?->email)
            <p>Para entrar, o participante solicita um link com o endereço {{ $participant->masked_email }} em <a href="{{ route('pwa.participant', absolute: false) }}">Meu Amigo Secreto</a>. O link é enviado ao titular.</p>
        @elseif ($assistedAccessUrl)
            <p>Para voltar ao grupo, o participante solicita um novo código com o celular cadastrado.</p>
            <div class="invite-block" data-copy-link>
                <label for="assisted-access-link">Link para voltar ao grupo</label>
                <div class="invite-copy-field">
                    <input id="assisted-access-link" type="text" readonly value="{{ $assistedAccessUrl }}">
                    <button type="button" aria-label="Copiar link de acesso"><svg class="invite-icon" aria-hidden="true"><use href="#invite-copy"/></svg></button>
                </div>
                <p class="invite-copy-status" role="status"></p>
            </div>
        @else
            <p>O titular usa o celular verificado em <a href="{{ route('participant.identity', absolute: false) }}">Acesso do participante</a>, quando a confirmação por WhatsApp estiver habilitada.</p>
        @endif
    @elseif ($revealOnly && $participant->first_revealed_at)
        <p class="notice" role="status">Resultado já consultado em {{ $participant->first_revealed_at->format('d/m/Y H:i') }}.</p>
    @elseif ($needsReplacement && (!$revealOnly || $canIssueReveal))
        <p class="notice">Substitua o convite anterior para vincular o novo código ao contato autorizado.</p>
    @elseif ($participant->hasActiveInvite())
        <div class="invite-state" @if (session('invite_status')) role="status" @endif>
            <span class="invite-state-check"><svg class="invite-icon" aria-hidden="true"><use href="#invite-check"/></svg></span>
            <div>
                <strong>{{ $activeRevealCode ? 'Código de revelação pronto' : ($qr ? 'Convite pronto!' : 'Convite ativo') }}</strong>
                <p><svg class="invite-icon" aria-hidden="true"><use href="#invite-calendar"/></svg>
                    <span>Convite ativo até <time datetime="{{ $participant->invite_expires_at->toIso8601String() }}">{{ $participant->invite_expires_at->format('d/m/Y H:i') }}</time>.</span>
                </p>
            </div>
        </div>
    @elseif ($participant->invite_expires_at)
        <p>Convite vencido.</p>
    @else
        <p>Sem convite ativo.</p>
    @endif

    @if ($qr)
        <div class="invite-note">
            <svg class="invite-icon" aria-hidden="true"><use href="#invite-info"/></svg>
            <p>Envie o link, o QR ou o código somente para {{ $participant->name }}.
                @if ($activeRevealCode)
                    <span class="invite-help">A primeira pessoa que usar o código verá o resultado. A data da consulta ficará registrada e o código será invalidado.</span>
                @elseif ($verified)
                    <span class="invite-help">{{ $requiresEmail ? 'O ingresso precisa ser confirmado pelo e-mail cadastrado.' : 'O ingresso precisa ser confirmado pelo contato autorizado.' }}</span>
                @endif
            </p>
        </div>

        <div class="invite-block">
            <div class="invite-block-heading">
                <span class="invite-tile"><svg class="invite-icon" aria-hidden="true"><use href="#invite-link-icon"/></svg></span>
                <div>
                    <label for="invite-link">Link privado</label>
                    <p>Use o link para enviar o convite a {{ $participant->name }}.</p>
                </div>
            </div>
            <div class="invite-link-row">
                <div data-copy-link>
                    <div class="invite-copy-field">
                        <input id="invite-link" type="text" readonly value="{{ $url }}" spellcheck="false">
                        <button type="button" aria-label="Copiar link" title="Copiar link"><svg class="invite-icon" aria-hidden="true"><use href="#invite-copy"/></svg></button>
                    </div>
                    <p class="invite-copy-status" role="status"></p>
                </div>
                @if ($whatsAppShareUrl)
                    <a class="button invite-share" href="{{ $whatsAppShareUrl }}" target="_blank" rel="noopener noreferrer">
                        <svg class="invite-icon" aria-hidden="true"><use href="#invite-whatsapp"/></svg> Compartilhar
                    </a>
                @endif
            </div>
        </div>

        <div class="invite-block" data-copy-link="Código">
            <div class="invite-block-heading">
                <span class="invite-tile"><svg class="invite-icon" aria-hidden="true"><use href="#invite-code-icon"/></svg></span>
                <div>
                    <label for="invite-code">{{ $activeRevealCode ? 'Código de revelação (uso único)' : ($verified ? 'Código de ingresso' : 'Código de acesso') }}</label>
                    <p>{{ $activeRevealCode ? 'A pessoa pode informar o código em Meu Amigo Secreto.' : $participant->name.' também pode entrar usando este código.' }}</p>
                </div>
            </div>
            <div class="invite-copy-field">
                <input id="invite-code" type="text" readonly value="{{ $code }}" spellcheck="false">
                <button type="button" aria-label="Copiar código" title="Copiar código"><svg class="invite-icon" aria-hidden="true"><use href="#invite-copy"/></svg></button>
            </div>
            <p class="invite-copy-status" role="status"></p>
        </div>

        <div class="invite-qr-panel">
            <div class="invite-block-heading invite-qr-heading">
                <span class="invite-tile"><svg class="invite-icon" aria-hidden="true"><use href="#invite-qr"/></svg></span>
                <div><h2>QR Code do convite</h2><p>Escaneie o QR Code com a câmera do celular para acessar o convite.</p></div>
            </div>
            <img class="invite-qr-image" src="{{ $qr }}" alt="QR Code do convite de {{ $participant->name }}">
            <a class="button secondary" href="{{ $qr }}" download="convite-amigo-secreto.png">
                <svg class="invite-icon" aria-hidden="true"><use href="#invite-download"/></svg> Baixar QR
            </a>
        </div>
    @else
        @if ($revealOnly)
            @if ($canIssueReveal)
                <p>Gere um código de uso único e envie em particular. Quem receber poderá consultar o resultado uma vez.</p>
            @elseif (!$participant->first_revealed_at)
                <p>O código de revelação ficará disponível após o sorteio, para quem tem um resultado individual.</p>
            @endif
        @elseif ($verified && !$participant->identity_id)
            <p>{{ $requiresEmail ? 'A pessoa precisa confirmar o ingresso pelo e-mail cadastrado.' : 'A pessoa precisa confirmar o contato autorizado para esta participação.' }}</p>
        @endif
        @if (!$needsReplacement && $participant->hasActiveInvite() && !$participant->identity_id)
            <p class="notice">Este convite foi emitido no formato anterior. Você pode substituí-lo para obter um link que fica disponível nesta tela.</p>
        @endif
    @endif

    @if ($assistedPhone)
        <section id="codigos-whatsapp" class="invite-note" aria-labelledby="assisted-whatsapp-title">
            <div>
                <h2 id="assisted-whatsapp-title">Códigos solicitados pelo WhatsApp</h2>
                @forelse ($assistedRequests as $accessRequest)
                    <p>Referência <strong>{{ $accessRequest['reference'] }}</strong> · Válido até {{ $accessRequest['expires']->format('H:i') }}</p>
                    <div class="invite-block" data-copy-link="Código">
                        <label for="whatsapp-code-{{ $loop->iteration }}">Código de 6 dígitos</label>
                        <div class="invite-copy-field">
                            <input id="whatsapp-code-{{ $loop->iteration }}" type="text" readonly value="{{ $accessRequest['code'] }}">
                            <button type="button" aria-label="Copiar código de 6 dígitos"><svg class="invite-icon" aria-hidden="true"><use href="#invite-copy"/></svg></button>
                        </div>
                        <p class="invite-copy-status" role="status"></p>
                    </div>
                    <a class="button invite-share" href="{{ $accessRequest['url'] }}" target="_blank" rel="noopener noreferrer">
                        <svg class="invite-icon" aria-hidden="true"><use href="#invite-whatsapp"/></svg> Abrir WhatsApp para enviar código
                    </a>
                @empty
                    <p>Nenhum código pendente. No primeiro acesso, o participante precisa abrir o convite individual e informar o celular cadastrado. Atualize a lista depois que ele enviar a solicitação.</p>
                @endforelse
                @if ($assistedRequests)
                    <p>Confira a referência com o participante e envie a mensagem na conversa com o número cadastrado.</p>
                @endif
                <form method="GET" action="{{ route('participants.qr', [$group, $participant], absolute: false) }}#codigos-whatsapp">
                    @if ($origin)
                        <input type="hidden" name="origem" value="{{ $origin }}">
                    @endif
                    <button type="submit" class="secondary">Atualizar lista</button>
                </form>
            </div>
        </section>
    @endif

    <div class="invite-footer">
        @if ($participant->hasActiveInvite() && !$participant->identity_id)
            <p>Substituir ou revogar invalida o convite anterior.</p>
        @endif

        @unless ($participant->identity_id)
            <div class="invite-actions">
                @if (!$revealOnly || $canIssueReveal)
                    <form method="POST" action="{{ route('participants.invite.store', [$group, $participant, 'origem' => $origin], absolute: false) }}"
                          @if ($participant->hasActiveInvite()) onsubmit="return confirm('Substituir este convite?')" @endif>
                        @csrf
                        <button type="submit">
                            <svg class="invite-icon" aria-hidden="true"><use href="#invite-renew"/></svg>
                            {{ $revealOnly ? ($activeRevealCode ? 'Substituir código' : 'Gerar código de revelação') : ($participant->hasActiveInvite() ? 'Substituir convite' : 'Gerar convite') }}
                        </button>
                    </form>
                @endif
                @if ($assistedPhone && $canIssueReveal && !$activeRevealCode)
                    <form method="POST" action="{{ route('participants.invite.store', [$group, $participant, 'origem' => $origin], absolute: false) }}"
                          @if ($participant->hasActiveInvite()) onsubmit="return confirm('Substituir o convite por um código que só revela o resultado?')" @endif>
                        @csrf
                        <button type="submit" class="secondary" name="reveal_only" value="1">Gerar código só para revelar</button>
                    </form>
                @endif
                @if ($participant->pwa_access_hash)
                    <form method="POST" action="{{ route('participants.invite.destroy', [$group, $participant, 'origem' => $origin], absolute: false) }}"
                          onsubmit="return confirm('Revogar este convite?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger">
                            <svg class="invite-icon" aria-hidden="true"><use href="#invite-remove"/></svg> Revogar convite
                        </button>
                    </form>
                @endif
            </div>
        @endunless

        <a class="invite-back" href="{{ route($origin === 'sorteio' ? 'draw.show' : 'groups.edit', $group, absolute: false) }}">← Voltar</a>
    </div>
</section>
@endsection
