@extends('layouts.amigo-secreto-private')

@section('title', 'Meu Amigo Secreto')
@section('private-body-class', 'participant-portal-page')

<x-amigo-secreto-form-assets />

@push('head')
    <link rel="stylesheet" href="{{ asset('css/participant-portal.css') }}?v=2">
    <script src="{{ asset('pwa-participant.js') }}?v=12" defer></script>
@endpush

@section('content')
<svg class="portal-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="portal-gift" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8M12 8v12m0-12H8.5A2.5 2.5 0 1 1 11 5.5L12 8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5L12 8Z"/></symbol>
    <symbol id="portal-people" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3"/><path d="M3 21v-3a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v3m1-17a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5v2"/></symbol>
    <symbol id="portal-list" viewBox="0 0 24 24"><path d="M8 5h12M8 12h12M8 19h12M4 5h.01M4 12h.01M4 19h.01"/></symbol>
    <symbol id="portal-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
    <symbol id="portal-save" viewBox="0 0 24 24"><path d="M4 4h13l3 3v13H4zm4 0v6h8V4m-8 16v-6h8v6"/></symbol>
    <symbol id="portal-bell" viewBox="0 0 24 24"><path d="M5 9a7 7 0 1 1 14 0c0 5 2 7 2 7H3s2-2 2-7Zm5 11a2 2 0 0 0 4 0"/></symbol>
    <symbol id="portal-exit" viewBox="0 0 24 24"><path d="M11 3H4v18h7m-2-9h12m-5-5 5 5-5 5"/></symbol>
    <symbol id="portal-chat" viewBox="0 0 24 24"><path d="M4 4h16v12H8l-4 4zm4 5h8m-8 3h5"/></symbol>
    <symbol id="portal-envelope" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
    <symbol id="portal-ticket" viewBox="0 0 24 24"><path d="M3 5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6V5Zm9 4h.01m0 3h.01m0 3h.01"/></symbol>
    <symbol id="portal-send" viewBox="0 0 24 24"><path d="m21 3-7 18-4-7-7-4 18-7Zm-11 11L21 3"/></symbol>
    <symbol id="portal-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></symbol>
</svg>

<div class="portal-decoration" aria-hidden="true"><svg class="portal-icon"><use href="#portal-gift"/></svg></div>

<section class="card portal-card" aria-labelledby="participant-title">
    @php($showEntry = !$participant || $errors->hasAny(['code', 'email']) || session('invite_error') || session('recovery_status'))
    <div class="portal-heading">
        <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-gift"/></svg></span>
        <div>
            <h1 id="participant-title">Meu Amigo Secreto</h1>
            @if ($participant && !$showEntry)
                <p class="portal-identity">{{ $participant->name }} · {{ $participant->group?->name }}</p>
            @endif
            <p class="portal-entry-intro">Entre para acompanhar seu grupo e consultar o resultado do sorteio.</p>
        </div>
        <img class="portal-entry-gifts" src="{{ asset('images/participant-gifts.webp') }}" width="640" height="427" alt="">
    </div>
    @if (session('identity_status'))
        <p class="notice" role="status">{{ session('identity_status') }}</p>
    @endif

    <div id="participant-entry" @if (!$showEntry) hidden @endif>
        @if (session('invite_error'))
            <p class="error" role="alert">{{ session('invite_error') }}</p>
        @endif
        <div class="participant-access-options portal-access-options">
            <div class="portal-access-tabs" role="tablist" aria-label="Forma de acesso" hidden>
                <button id="participant-tab-email" type="button" role="tab" aria-selected="false" aria-controls="participant-email-content" tabindex="-1">
                    <svg class="portal-icon" aria-hidden="true"><use href="#portal-envelope"/></svg> Entrar por e-mail
                </button>
                <button id="participant-tab-invite" type="button" role="tab" aria-selected="false" aria-controls="participant-invite-content" tabindex="-1">
                    <svg class="portal-icon" aria-hidden="true"><use href="#portal-ticket"/></svg> Usar código de convite
                </button>
            </div>
            <details id="participant-email" name="participant-access" @if (!$errors->has('code')) open @endif>
                <summary>Entrar por e-mail</summary>
                <div id="participant-email-content" class="participant-access-content">
                    <div class="portal-access-note">
                        <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-envelope"/></svg></span>
                        <div><h2>Acesso por e-mail</h2><p>Já entrou no grupo? Informe seu e-mail cadastrado para receber um novo link e voltar a qualquer momento.</p></div>
                    </div>
                    @if (session('recovery_status'))
                        <p class="notice" role="status">{{ session('recovery_status') }}</p>
                    @endif
                    <form method="POST" action="{{ route('pwa.participant.recover', absolute: false) }}">
                        @csrf
                        <label for="recovery-email">Seu e-mail</label>
                        <input id="recovery-email" name="email" type="email" autocomplete="email" required maxlength="255" placeholder="seu@email.com" value="{{ old('email') }}">
                        @error('email')
                            <p class="error" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit"><svg class="portal-icon" aria-hidden="true"><use href="#portal-send"/></svg> Enviar link de acesso</button>
                    </form>
                </div>
            </details>
            <details id="participant-invite" name="participant-access" @if ($errors->has('code')) open @endif>
                <summary>Usar código de convite</summary>
                <div id="participant-invite-content" class="participant-access-content">
                    <div class="portal-access-note">
                        <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-ticket"/></svg></span>
                        <div><h2>Acesso por convite</h2><p>Use o código que recebeu para solicitar ingresso ou consultar seu resultado com um código de revelação.</p></div>
                    </div>
                    <form method="POST" action="{{ route('pwa.participant.verify', absolute: false) }}">
                        @csrf
                        <label for="participant-code">Código do convite ou de revelação</label>
                        <input id="participant-code" name="code" type="text" autocomplete="off" required maxlength="48"
                               data-reveal-pattern="{{ \App\Services\ParticipantInvitation::REVEAL_CODE_PATTERN }}">
                        @error('code')
                            <p class="error" role="alert">{{ $message }}</p>
                        @enderror
                        <p id="participant-reveal-notice" class="notice" hidden>O código será consumido ao mostrar o resultado. Anote o nome antes de fechar esta página.</p>
                        <button type="submit"><svg class="portal-icon" aria-hidden="true"><use href="#portal-ticket"/></svg> <span id="participant-code-submit">Continuar com código</span></button>
                    </form>
                </div>
            </details>
        </div>
        <div class="portal-access-switch" hidden>
            <p><svg class="portal-icon" aria-hidden="true"><use href="#portal-info"/></svg> <span data-portal-switch-note></span></p>
            <button type="button" class="secondary"><svg class="portal-icon" aria-hidden="true"><use href="#portal-ticket" data-portal-switch-icon/></svg> <span data-portal-switch-label></span></button>
        </div>
        @if (request()->attributes->has('participant.identity') || \App\Services\ParticipantWhatsApp::enabled())
            <p><a href="{{ route('participant.identity', absolute: false) }}">Meus grupos e opções de acesso</a></p>
        @endif
    </div>
    @if ($participant)
        <div id="participant-session" @if ($showEntry) hidden @endif>
            <div id="pwa-participant" data-participant="{{ $participant->id }}" data-csrf="{{ csrf_token() }}"
                 data-draw-id="{{ $assignment?->draw_id }}"
                 data-invite-scope="{{ $participant->inviteScope(request()->attributes->get('participant.identity')?->session_version) }}"
                 data-status-url="{{ route('participant.status.update', absolute: false) }}"
                 data-push-url="{{ route('pwa.push.subscribe', absolute: false) }}"
                 data-push-status-url="{{ route('pwa.push.status', absolute: false) }}"
                 data-push-key="{{ \App\Jobs\SendDrawWebPush::enabled() ? config('services.web_push.public_key') : '' }}">
                @php($participation = $participant->participation_status)
                <section class="section portal-section" aria-labelledby="participation-heading">
                    <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-people"/></svg></span>
                    <div>
                        <h2 id="participation-heading">Minha participação</h2>
                        <p class="portal-badge" data-participation="{{ $participation }}">
                            @if ($participation === \App\Models\AmigoSecreto\Participant::PARTICIPATION_CONFIRMED)
                                <svg class="portal-icon" aria-hidden="true"><use href="#portal-check"/></svg>
                            @endif
                            {{ $participant->participationLabel() }}
                        </p>
                        @if (session('participation_status'))
                            <p class="notice" role="status">{{ session('participation_status') }}</p>
                        @endif
                        @error('response') <p class="error" role="alert">{{ $message }}</p> @enderror
                        @unless ($hasActiveDraw)
                            <form method="POST" class="actions" action="{{ route('pwa.participant.respond', absolute: false) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="participant_id" value="{{ $participant->id }}">
                                @if ($participant->participation_status !== \App\Models\AmigoSecreto\Participant::PARTICIPATION_CONFIRMED)
                                    <button type="submit" name="response" value="confirmed">Confirmar participação</button>
                                @endif
                                @if ($participant->participation_status !== \App\Models\AmigoSecreto\Participant::PARTICIPATION_DECLINED)
                                    <button type="submit" name="response" value="declined" class="secondary">Recusar participação</button>
                                @endif
                            </form>
                        @endunless
                        @if ($assignment?->receiver)
                            <div class="result portal-result">
                                <span class="portal-result-gift" aria-hidden="true">🎁</span>
                                <div>
                                    <p>Você tirou <strong>{{ $assignment->receiver->name }}</strong>.</p>
                                    @if ($assignment->receiver->wishlist)
                                        <p>Sugestão de presente</p>
                                        <p class="wishlist-text">{{ $assignment->receiver->wishlist }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="actions portal-gift-actions">
                                <button type="button" class="secondary" data-gift-status="shared_gift_idea" @disabled($participant->shared_gift_idea)>
                                    {{ $participant->shared_gift_idea ? 'Ideia de presente compartilhada' : 'Marcar ideia como compartilhada' }}
                                </button>
                                <button type="button" id="pwa-gift" data-recorded="{{ $participant->bought_gift ? 'yes' : 'no' }}"
                                        @disabled($participant->bought_gift)>
                                    {{ $participant->bought_gift ? 'Presente marcado como comprado' : 'Marcar presente como comprado' }}
                                </button>
                            </div>
                            <p id="pwa-sync-status" class="notice" role="status"></p>
                            <button type="button" id="pwa-sync-retry" class="secondary" hidden>Tentar sincronizar</button>
                            <a id="pwa-sync-login" href="{{ route('pwa.participant', absolute: false) }}" hidden>Verificar acesso novamente</a>
                        @elseif ($hasActiveDraw)
                            <p>Você não está entre os participantes deste sorteio.</p>
                        @else
                            <p>O sorteio ainda não foi realizado.</p>
                        @endif
                    </div>
                </section>

                @if ($assignment?->receiver)
                    <form method="POST" class="section portal-section" data-track-changes action="{{ route('pwa.participant.wishlist', absolute: false) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="participant_id" value="{{ $participant->id }}">
                        <input type="hidden" name="draw_id" value="{{ $assignment->draw_id }}">
                        <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-list"/></svg></span>
                        <div>
                            <label for="participant-wishlist">Minha lista de desejos</label>
                            <p id="wishlist-help" class="portal-help">Seu amigo secreto poderá ver esta lista. Deixe em branco para remover a sugestão.</p>
                            <textarea id="participant-wishlist" name="wishlist" rows="3" maxlength="1000" aria-describedby="wishlist-help"
                                      placeholder="Ex.: livro, camiseta, kit de café..."
                                      data-original-value="{{ $participant->wishlist }}">{{ old('wishlist', $participant->wishlist) }}</textarea>
                            @error('wishlist') <p class="error" role="alert">{{ $message }}</p> @enderror
                            @if (session('wishlist_status'))
                                <p class="notice" role="status">{{ session('wishlist_status') }}</p>
                            @endif
                            <button type="submit"><svg class="portal-icon" aria-hidden="true"><use href="#portal-save"/></svg> Salvar lista de desejos</button>
                        </div>
                    </form>
                @endif

                @if ($chatTopics !== [])
                    <section class="section portal-section" aria-labelledby="chat-topics-heading">
                        <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-chat"/></svg></span>
                        <div>
                            <h2 id="chat-topics-heading">Chat anônimo</h2>
                            <div class="actions">
                                @foreach ($chatTopics as $topic)
                                    <a class="button secondary" href="{{ route('pwa.chat.show', $topic['id'], absolute: false) }}">
                                        {{ $topic['title'] }}
                                        @if ($topic['unread']) · {{ $topic['unread'] }} {{ $topic['unread'] === 1 ? 'nova mensagem' : 'novas mensagens' }} @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

                @php($canReceiveEmail = request()->attributes->get('participant.identity')?->email || (!$participant->identity_id && $participant->email))
                @php($canReceivePush = \App\Jobs\SendDrawWebPush::enabled())
                @if ($canReceiveEmail || $canReceivePush || session('notification_status'))
                    <section class="section portal-section" aria-labelledby="notification-heading">
                        <span class="portal-tile"><svg class="portal-icon" aria-hidden="true"><use href="#portal-bell"/></svg></span>
                        <div class="portal-notifications">
                            <div>
                                <h2 id="notification-heading">Notificações</h2>
                                <p class="portal-help">Receba avisos sobre o sorteio e o seu grupo.</p>
                            </div>
                            @if (session('notification_status'))
                                <p class="notice" role="status">{{ session('notification_status') }}</p>
                            @endif
                            <div class="actions">
                                @if ($canReceiveEmail)
                                    <form method="POST" action="{{ route('pwa.participant.email', absolute: false) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="enabled" value="{{ $participant->draw_email_enabled ? '0' : '1' }}">
                                        <button class="secondary">{{ $participant->draw_email_enabled ? 'Desativar avisos por e-mail' : 'Ativar avisos por e-mail' }}</button>
                                    </form>
                                @endif
                                @if ($canReceivePush)
                                    <button type="button" id="pwa-push-toggle" class="secondary" disabled>Ativar notificações</button>
                                @endif
                            </div>
                            @if ($canReceivePush)
                                <p id="pwa-push-status" class="notice" role="status"></p>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
            <form method="POST" action="{{ route('pwa.participant.logout', absolute: false) }}" class="section">
                @csrf
                <button class="secondary"><svg class="portal-icon" aria-hidden="true"><use href="#portal-exit"/></svg> Sair deste acesso</button>
            </form>
        </div>
    @endif
</section>
@endsection
