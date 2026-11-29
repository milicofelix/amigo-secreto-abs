@extends('layouts.amigo-secreto-private')

@section('title', 'Acesso do participante')

<x-amigo-secreto-form-assets />

@push('head')
    <script src="{{ asset('participant-identity.js') }}?v=6" defer></script>
@endpush

@section('content')
<section class="card">
    <h1>Acesso do participante</h1>
    @if (session('identity_status'))
        <p class="notice" role="status">{{ session('identity_status') }}</p>
    @endif
    @foreach ($errors->all() as $error)
        <p class="error" role="alert">{{ $error }}</p>
    @endforeach

    <form id="identity-confirmation" method="POST" action="{{ route('participant.identity.verify', absolute: false) }}" hidden>
        @csrf
        <input name="token" type="hidden">
        <p id="identity-confirmation-instructions">Confirme para acessar sua conta.</p>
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
            <button id="identity-confirmation-submit" type="submit">Confirmar acesso</button>
        </div>
    </form>

    <form id="identity-request" method="POST" action="{{ route('participant.identity.link', absolute: false) }}"
          @if (session('invite_link_requested') && !$errors->any()) data-invite-requested @endif>
        @csrf
        <p id="identity-instructions">Use o e-mail da sua conta para receber um link de acesso.</p>
        <label for="identity-email">Seu e-mail</label>
        <input id="identity-email" name="email" type="email" autocomplete="email" required maxlength="255" value="{{ old('email') }}">
        <details id="identity-invite">
            <summary>Tenho código de convite</summary>
            <label for="identity-invite-code">Código de ingresso</label>
            <input id="identity-invite-code" name="invite" type="text" autocomplete="off" maxlength="24">
        </details>
        <div class="actions">
            <button id="identity-request-submit" type="submit">Enviar link de acesso</button>
        </div>
    </form>

    @if ($whatsAppEnabled)
        <section id="identity-whatsapp" class="section">
            <h2>Acesso pelo WhatsApp</h2>
            @if ($whatsAppPending)
                <form method="POST" action="{{ route('participant.identity.whatsapp.verify', absolute: false) }}">
                    @csrf
                    <label for="identity-otp">Código de 6 dígitos do WhatsApp</label>
                    <input id="identity-otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code"
                           pattern="[0-9]{6}" maxlength="6" required>
                    @if (session('participant_whatsapp.joining'))
                        <label for="identity-whatsapp-name">Seu nome (para convite geral)</label>
                        <input id="identity-whatsapp-name" name="name" type="text" autocomplete="name" maxlength="255" value="{{ old('name') }}">
                    @endif
                    <button>Confirmar código</button>
                </form>
            @endif
            <details id="identity-whatsapp-entry">
                <summary>{{ $whatsAppPending ? 'Solicitar outro código pelo WhatsApp' : 'Receber código pelo WhatsApp' }}</summary>
                <form id="identity-whatsapp-request" method="POST" action="{{ route('participant.identity.whatsapp', absolute: false) }}">
                    @csrf
                    <label for="identity-phone">Seu celular com DDD</label>
                    <input id="identity-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" required
                           placeholder="(11) 99999-9999">
                    <label for="identity-whatsapp-invite">Código de ingresso, se houver</label>
                    <input id="identity-whatsapp-invite" name="invite" type="text" autocomplete="off" maxlength="24">
                    <button class="secondary">Enviar código pelo WhatsApp</button>
                </form>
            </details>
        </section>
    @endif

    @if ($identity)
        <div id="identity-account">
        <section class="section">
            <h2>Meus grupos</h2>
            @if ($identity->email)
                <p>Conta em uso <strong>{{ $identity->email }}</strong></p>
            @endif
            @forelse ($members as $member)
                <form class="actions" method="POST" action="{{ route('participant.identity.select', absolute: false) }}">
                    @csrf
                    <input type="hidden" name="participant_id" value="{{ $member->id }}">
                    <button class="secondary">{{ $member->group->name }}</button>
                </form>
            @empty
                @if ($pending->isEmpty())
                    <p>Nenhum grupo vinculado.</p>
                @endif
            @endforelse
            @if ($pending->isNotEmpty())
                <h3>Solicitações de ingresso</h3>
                <ul>
                    @foreach ($pending as $item)
                        <li>{{ $item->group->name }} · Aguardando aprovação</li>
                    @endforeach
                </ul>
                <a href="{{ route('participant.identity', absolute: false) }}" class="button secondary">Atualizar status</a>
            @endif
        </section>

        <details class="section">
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
                    <input id="identity-new-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" required>
                    <button class="secondary">Enviar código de confirmação</button>
                </form>
            </details>
        @endif
        <form class="section" method="POST" action="{{ route('pwa.participant.logout', absolute: false) }}">
            @csrf
            <button class="secondary">Sair</button>
        </form>
        </div>
    @endif
</section>
@endsection
