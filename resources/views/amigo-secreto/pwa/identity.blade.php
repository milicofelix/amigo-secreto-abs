@extends('layouts.amigo-secreto-private')

@section('title', 'Acesso do participante')
@section('private-body-class', 'as-celebration-page identity-page')

<x-amigo-secreto-form-assets />

@push('head')
    <link rel="stylesheet" href="{{ asset('css/amigo-secreto-celebration.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/participant-identity.css') }}?v=2">
    <script src="{{ asset('participant-identity.js') }}?v=9" defer></script>
@endpush

@section('content')
<x-amigo-secreto-celebration-hero title="Acesso do participante">
    Receba um link de acesso ou use um código para solicitar ingresso em um grupo.
</x-amigo-secreto-celebration-hero>

<svg class="identity-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="identity-mail-icon" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></symbol>
    <symbol id="identity-ticket-icon" viewBox="0 0 24 24"><path d="M3 5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6V5Zm11 3v1m0 3v1m0 3v1"/></symbol>
    <symbol id="identity-send-icon" viewBox="0 0 24 24"><path d="m22 2-7 20-4-9-9-4 20-7ZM11 13 22 2"/></symbol>
    <symbol id="identity-group-icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"/><path d="M5 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M5 9a2 2 0 1 0-2-2m16 2a2 2 0 1 1 2-2M2 16a4 4 0 0 1 3-4m17 4a4 4 0 0 0-3-4"/></symbol>
    <symbol id="identity-refresh-icon" viewBox="0 0 24 24"><path d="M20 11a8 8 0 0 0-14-5L3 9m0-5v5h5m-4 4a8 8 0 0 0 14 5l3-3m0 5v-5h-5"/></symbol>
    <symbol id="identity-account-icon" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></symbol>
    <symbol id="identity-exit-icon" viewBox="0 0 24 24"><path d="M10 4H4v16h6m4-12 4 4-4 4m-6-4h10"/></symbol>
</svg>

<section class="card identity-card" aria-label="Painel de acesso">
    @if (session('identity_status'))
        <p class="notice identity-feedback" role="status">{{ session('identity_status') }}</p>
    @endif
    @foreach ($errors->all() as $error)
        <p class="error identity-feedback" role="alert">{{ $error }}</p>
    @endforeach

    <form id="identity-confirmation" class="identity-entry" method="POST" action="{{ route('participant.identity.verify', absolute: false) }}" hidden>
        @csrf
        <h2>Confirme seu acesso</h2>
        <p id="identity-confirmation-instructions">Confirme para acessar sua conta.</p>
        <label for="identity-confirmation-token">Código de confirmação</label>
        <input id="identity-confirmation-token" name="token" type="text" autocomplete="off" spellcheck="false" readonly>
        <div id="identity-join-fields" hidden>
            <label for="identity-confirmation-email">E-mail que recebeu este link</label>
            <input id="identity-confirmation-email" name="confirmation_email" type="email" autocomplete="off" maxlength="255"
                   value="{{ old('confirmation_email') }}" disabled>
            <label for="identity-name">Nome completo</label>
            <input id="identity-name" name="name" type="text" autocomplete="section-ingresso name" maxlength="255"
                   value="{{ old('name') }}" disabled>
            <label for="identity-join-whatsapp">WhatsApp (opcional)</label>
            <input id="identity-join-whatsapp" name="whatsapp" type="tel" autocomplete="section-ingresso tel" maxlength="32"
                   value="{{ old('whatsapp') }}" placeholder="(11) 98899-8877" aria-describedby="identity-join-whatsapp-help" data-phone-br disabled>
            <p id="identity-join-whatsapp-help">Número com DDD para contato do grupo.</p>
        </div>
        <div class="actions">
            <button id="identity-confirmation-submit" class="identity-primary" type="submit">Confirmar acesso</button>
        </div>
    </form>

    <div id="identity-entry" class="identity-entry">
        <div id="identity-tabs" class="identity-tabs" role="tablist" aria-label="Forma de acesso" hidden>
            <button id="identity-tab-email" type="button" role="tab" aria-selected="true" aria-controls="identity-request">
                <svg class="identity-icon" aria-hidden="true"><use href="#identity-mail-icon"/></svg>Entrar por e-mail
            </button>
            <button id="identity-tab-invite" type="button" role="tab" aria-selected="false" aria-controls="identity-request" tabindex="-1">
                <svg class="identity-icon" aria-hidden="true"><use href="#identity-ticket-icon"/></svg>Usar código de convite
            </button>
        </div>
        <form id="identity-request" class="identity-request" method="POST" action="{{ route('participant.identity.link', absolute: false) }}"
              @if ($errors->has('invite')) data-invite-error @endif
              @if (session('invite_link_requested') && !$errors->any()) data-invite-requested @endif>
            @csrf
            <div class="identity-guidance">
                <span class="identity-icon-tile"><svg class="identity-icon" aria-hidden="true"><use id="identity-guidance-icon" href="#identity-mail-icon"/></svg></span>
                <div>
                    <h2 id="identity-entry-title">Receba um link de acesso</h2>
                    <p id="identity-instructions">Informe o e-mail da sua conta para entrar e acompanhar seus grupos.</p>
                </div>
            </div>
            <label for="identity-email">Seu e-mail</label>
            <input id="identity-email" name="email" type="email" autocomplete="email" required maxlength="255" value="{{ old('email') }}">
            <div id="identity-invite">
                <label for="identity-invite-code">Código de ingresso</label>
                <input id="identity-invite-code" name="invite" type="text" autocomplete="off" maxlength="24">
            </div>
            <div class="actions">
                <button id="identity-request-submit" class="identity-primary" type="submit">
                    <svg class="identity-icon" aria-hidden="true"><use href="#identity-send-icon"/></svg>
                    <span id="identity-request-label">Enviar link de acesso</span>
                </button>
            </div>
        </form>
    </div>

        <section id="identity-whatsapp" class="section" tabindex="-1">
            <h2>Acesso pelo WhatsApp</h2>
            @unless ($whatsAppEnabled)
                <p>O organizador envia o código ao celular cadastrado. Use o código no mesmo navegador em até 5 minutos.</p>
            @endunless
            @if ($whatsAppPending)
                @if ($whatsAppReference)
                    <p>Referência da solicitação <strong>{{ $whatsAppReference }}</strong>. Envie essa referência ao organizador. Ele envia o código numérico em uma mensagem no WhatsApp.</p>
                @endif
                <form method="POST" action="{{ route('participant.identity.whatsapp.verify', absolute: false) }}">
                    @csrf
                    <label for="identity-otp">Código de 6 dígitos recebido no WhatsApp</label>
                    <input id="identity-otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code"
                           pattern="[0-9]{6}" maxlength="6" required>
                    @if (session('participant_whatsapp.joining'))
                        <label for="identity-whatsapp-name">Seu nome (para convite geral)</label>
                        <input id="identity-whatsapp-name" name="name" type="text" autocomplete="name" maxlength="255" value="{{ old('name') }}">
                    @endif
                    <button>Confirmar código</button>
                </form>
            @endif
            <details id="identity-whatsapp-entry" @if($errors->has('phone') || $whatsAppGroup) open @endif>
                <summary>{{ $whatsAppPending ? 'Solicitar outro código pelo WhatsApp' : 'Receber código pelo WhatsApp' }}</summary>
                <form id="identity-whatsapp-request" method="POST" action="{{ route('participant.identity.whatsapp', absolute: false) }}">
                    @csrf
                    @if ($whatsAppGroup)
                        <input name="group_id" type="hidden" value="{{ $whatsAppGroup }}">
                    @endif
                    <label for="identity-phone">Seu celular com DDD</label>
                    <input id="identity-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" required
                           placeholder="(11) 98899-8877" aria-describedby="identity-phone-help" data-phone-br>
                    <p id="identity-phone-help">Digite o DDD e os 9 dígitos do celular.</p>
                    <label for="identity-whatsapp-invite">Código do convite individual (primeiro acesso)</label>
                    <input id="identity-whatsapp-invite" name="invite" type="text" autocomplete="off" maxlength="24"
                           value="{{ $whatsAppInvite }}">
                    @unless ($whatsAppEnabled)
                        <p>Use o convite individual no primeiro acesso. Se já entrou no grupo, informe só seu celular.</p>
                    @endunless
                    <button class="secondary">{{ $whatsAppEnabled ? 'Enviar código pelo WhatsApp' : 'Solicitar código ao organizador' }}</button>
                </form>
            </details>
            <p id="identity-other-access" hidden><a href="{{ route('participant.identity', absolute: false) }}">Outras formas de acesso</a></p>
        </section>

    @if ($identity)
        <div id="identity-account">
            <section class="section identity-groups" aria-labelledby="identity-groups-title">
                <h2 id="identity-groups-title" class="identity-heading"><svg class="identity-icon" aria-hidden="true"><use href="#identity-group-icon"/></svg>Meus grupos</h2>
                @forelse ($members as $member)
                    <form method="POST" action="{{ route('participant.identity.select', absolute: false) }}">
                        @csrf
                        <input type="hidden" name="participant_id" value="{{ $member->id }}">
                        <button class="identity-group-row" type="submit">
                            <span class="identity-icon-tile"><svg class="identity-icon" aria-hidden="true"><use href="#identity-group-icon"/></svg></span>
                            <span><strong>{{ $member->group->name }}</strong><span class="identity-group-status">Abrir grupo</span></span>
                            <span class="identity-group-arrow" aria-hidden="true">›</span>
                        </button>
                    </form>
                @empty
                    @if ($pending->isEmpty())
                        <p>Nenhum grupo vinculado.</p>
                    @endif
                @endforelse
                @if ($pending->isNotEmpty())
                    @foreach ($pending as $item)
                        <div class="identity-group-row">
                            <span class="identity-icon-tile"><svg class="identity-icon" aria-hidden="true"><use href="#identity-group-icon"/></svg></span>
                            <div><strong>{{ $item->group->name }}</strong><span class="identity-group-status identity-pending">Aguardando aprovação</span></div>
                        </div>
                    @endforeach
                    <a href="{{ route('participant.identity', absolute: false) }}" class="button secondary identity-action">
                        <svg class="identity-icon" aria-hidden="true"><use href="#identity-refresh-icon"/></svg>Atualizar status
                    </a>
                @endif
            </section>

            <section class="section" aria-labelledby="identity-account-title">
                <h2 id="identity-account-title" class="identity-heading"><svg class="identity-icon" aria-hidden="true"><use href="#identity-account-icon"/></svg>Minha conta</h2>
                <p class="identity-contact">Conta em uso <strong>{{ $identity->email ?? '+'.$identity->phone }}</strong></p>
                @unless ($assisted)
                <details class="identity-account-settings" @if($errors->has('new_email')) open @endif>
                    <summary>Alterar e-mail da conta</summary>
                    <p>Confirme o novo endereço pelo link enviado a ele. A troca mantém seus grupos e encerra as sessões anteriores.</p>
                    <form method="POST" action="{{ route('participant.identity.email', absolute: false) }}">
                        @csrf
                        <label for="identity-new-email">Novo e-mail</label>
                        <input id="identity-new-email" name="new_email" type="email" autocomplete="email" required maxlength="255">
                        <button class="secondary">Enviar confirmação</button>
                    </form>
                </details>
                @if ($whatsAppEnabled)
                    <details class="section">
                        <summary>Adicionar ou alterar o celular da conta</summary>
                        <p>Confirme o número pelo WhatsApp no mesmo navegador. A alteração mantém suas participações e encerra as sessões anteriores.</p>
                        <form method="POST" action="{{ route('participant.identity.phone', absolute: false) }}">
                            @csrf
                            <label for="identity-new-phone">Celular com DDD</label>
                            <input id="identity-new-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" required
                                   placeholder="(11) 98899-8877" data-phone-br>
                            <button class="secondary">Enviar código de confirmação</button>
                        </form>
                    </details>
                @endif
                @endunless
            </section>
            <form class="section" method="POST" action="{{ route('pwa.participant.logout', absolute: false) }}">
                @csrf
                <button class="secondary identity-action" type="submit"><svg class="identity-icon" aria-hidden="true"><use href="#identity-exit-icon"/></svg>Sair</button>
            </form>
        </div>
    @endif
</section>
@endsection
