@extends('layouts.amigo-secreto-private')

@section('title', 'Meu Amigo Secreto')

<x-amigo-secreto-form-assets />

@push('head')
    <script src="{{ asset('pwa-participant.js') }}?v=10" defer></script>
@endpush

@section('content')
<section class="card">
    <h1>Meu Amigo Secreto</h1>
    @if (session('identity_status'))
        <p class="notice" role="status">{{ session('identity_status') }}</p>
    @endif

    @php($showEntry = !$participant || $errors->hasAny(['code', 'email']) || session('invite_error') || session('recovery_status'))
    <div id="participant-entry" @if (!$showEntry) hidden @endif>
        @if (session('invite_error'))
            <p class="error" role="alert">{{ session('invite_error') }}</p>
        @endif
        <div class="participant-access-options">
            <details id="participant-email" name="participant-access" @if (!$errors->has('code')) open @endif>
                <summary>Entrar por e-mail</summary>
                <div class="participant-access-content">
                    <p>Já faz parte de um grupo? Use o e-mail cadastrado para receber seu link de acesso.</p>
                    @if (session('recovery_status'))
                        <p class="notice" role="status">{{ session('recovery_status') }}</p>
                    @endif
                    <form method="POST" action="{{ route('pwa.participant.recover', absolute: false) }}">
                        @csrf
                        <label for="recovery-email">E-mail cadastrado</label>
                        <input id="recovery-email" name="email" type="email" autocomplete="email" required maxlength="255" value="{{ old('email') }}">
                        @error('email')
                            <p class="error" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit">Enviar link de acesso</button>
                    </form>
                </div>
            </details>
            <details id="participant-invite" name="participant-access" @if ($errors->has('code')) open @endif>
                <summary>Usar código de convite</summary>
                <div class="participant-access-content">
                    <p>Use o código que recebeu para solicitar ingresso ou abrir um convite antigo.</p>
                    <form method="POST" action="{{ route('pwa.participant.verify', absolute: false) }}">
                        @csrf
                        <label for="participant-code">Código do convite</label>
                        <input id="participant-code" name="code" type="password" autocomplete="off" required maxlength="48">
                        @error('code')
                            <p class="error" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit">Continuar com código</button>
                    </form>
                </div>
            </details>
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
            <p><strong>{{ $participant->name }}</strong> · {{ $participant->group?->name }}</p>
            @if ($chatTopics !== [])
                <section class="section" aria-labelledby="chat-topics-heading">
                    <h2 id="chat-topics-heading">Chat anônimo</h2>
                    <div class="actions">
                        @foreach ($chatTopics as $topic)
                            <a class="button secondary" href="{{ route('pwa.chat.show', $topic['id'], absolute: false) }}">
                                {{ $topic['title'] }}
                                @if ($topic['unread']) · {{ $topic['unread'] }} {{ $topic['unread'] === 1 ? 'nova mensagem' : 'novas mensagens' }} @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            <section class="section" aria-labelledby="participation-heading">
                <h2 id="participation-heading">Minha participação</h2>
                <p>{{ $participant->participationLabel() }}</p>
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
            </section>
            @if ($assignment?->receiver)
                <div class="result">
                    <p>Você tirou <strong>{{ $assignment->receiver->name }}</strong>.</p>
                    @if ($assignment->receiver->wishlist)
                        <p>Sugestão de presente</p>
                        <p class="wishlist-text">{{ $assignment->receiver->wishlist }}</p>
                    @endif
                </div>
                <div class="actions">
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
                <form method="POST" class="section" data-track-changes action="{{ route('pwa.participant.wishlist', absolute: false) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="participant_id" value="{{ $participant->id }}">
                    <input type="hidden" name="draw_id" value="{{ $assignment->draw_id }}">
                    <label for="participant-wishlist">Minha lista de desejos</label>
                    <p id="wishlist-help">Seu amigo secreto poderá ver esta lista. Deixe em branco para remover a sugestão.</p>
                    <textarea id="participant-wishlist" name="wishlist" rows="3" maxlength="1000" aria-describedby="wishlist-help"
                              data-original-value="{{ $participant->wishlist }}">{{ old('wishlist', $participant->wishlist) }}</textarea>
                    @error('wishlist') <p class="error" role="alert">{{ $message }}</p> @enderror
                    @if (session('wishlist_status'))
                        <p class="notice" role="status">{{ session('wishlist_status') }}</p>
                    @endif
                    <button type="submit">Salvar lista de desejos</button>
                </form>
            @elseif ($hasActiveDraw)
                <p>Você não está entre os participantes deste sorteio.</p>
            @else
                <p>O sorteio ainda não foi realizado.</p>
            @endif

            <section class="section" aria-label="Notificações">
                @if (session('notification_status'))
                    <p class="notice" role="status">{{ session('notification_status') }}</p>
                @endif
                <div class="actions">
                    @if (request()->attributes->get('participant.identity')?->email || (!$participant->identity_id && $participant->email))
                        <form method="POST" action="{{ route('pwa.participant.email', absolute: false) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="enabled" value="{{ $participant->draw_email_enabled ? '0' : '1' }}">
                            <button class="secondary">{{ $participant->draw_email_enabled ? 'Desativar avisos por e-mail' : 'Ativar avisos por e-mail' }}</button>
                        </form>
                    @endif
                    @if (\App\Jobs\SendDrawWebPush::enabled())
                        <button type="button" id="pwa-push-toggle" class="secondary" disabled>Ativar notificações</button>
                    @endif
                </div>
                @if (\App\Jobs\SendDrawWebPush::enabled())
                    <p id="pwa-push-status" class="notice" role="status"></p>
                @endif
            </section>
        </div>
        <form method="POST" action="{{ route('pwa.participant.logout', absolute: false) }}" class="section">
            @csrf
            <button class="secondary">Sair deste acesso</button>
        </form>
        </div>
    @endif
</section>
@endsection
