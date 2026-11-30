@extends('layouts.amigo-secreto-private')

@section('title', 'Chat anônimo')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/draw-chat.css') }}?v=1">
    <script src="{{ asset('draw-chat.js') }}?v=1" defer></script>
@endpush

@section('content')
<section class="card draw-chat" id="draw-chat"
         data-messages="{{ route('pwa.chat.messages', $conversation, absolute: false) }}"
         data-read="{{ route('pwa.chat.read', $conversation, absolute: false) }}">
    <a href="{{ route('pwa.participant', absolute: false) }}">← Voltar ao Meu Amigo Secreto</a>
    <h1>{{ $title }}</h1>
    <p class="chat-help">Evite escrever nomes, contatos ou detalhes que revelem sua identidade. A conversa encerra na revelação coletiva ou no cancelamento do sorteio. As mensagens são apagadas após {{ trans_choice('{1} :count dia|[2,*] :count dias', max(1, config('features.chat_retention_days'))) }} do encerramento.</p>

    <form id="chat-mute" method="POST" action="{{ route('pwa.chat.mute', $conversation, absolute: false) }}">
        @csrf
        <input name="muted" type="hidden" value="{{ $muted ? '0' : '1' }}">
        <button class="secondary" type="submit">{{ $muted ? 'Reativar avisos' : 'Silenciar avisos' }}</button>
    </form>
    @foreach ($errors->all() as $error)
        <p class="error" role="alert">{{ $error }}</p>
    @endforeach

    <div class="chat-history" id="chat-history">
        <button id="chat-older" class="secondary" type="button" @if (!$more) hidden @endif>Ver mensagens anteriores</button>
        <p id="chat-empty" @if ($messages) hidden @endif>Nenhuma mensagem ainda.</p>
        <ol id="chat-messages" aria-label="Mensagens" aria-live="polite" aria-relevant="additions">
            @foreach ($messages as $message)
                <li data-sequence="{{ $message['sequence'] }}" @class(['chat-message', 'chat-message-mine' => $message['mine']])>
                    <small>{{ $message['mine'] ? 'Você' : $title }} · {{ $message['time'] }}</small>
                    <p>{{ $message['body'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
    <p id="chat-status" class="chat-status" role="status"></p>
    <form id="chat-send" method="POST" action="{{ route('pwa.chat.send', $conversation, absolute: false) }}" data-other-label="{{ $title }}">
        @csrf
        <input name="request_id" type="hidden" value="{{ \Illuminate\Support\Str::uuid() }}">
        <label for="chat-body">Mensagem</label>
        <textarea id="chat-body" name="body" rows="3" maxlength="1000" required></textarea>
        <button type="submit">Enviar mensagem</button>
    </form>
</section>
@endsection
