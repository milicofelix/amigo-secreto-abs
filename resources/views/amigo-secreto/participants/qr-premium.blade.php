@extends('layouts.amigo-secreto-private')

@section('title', 'Convite do participante')

@section('content')
<section class="card">
    <h1>Convite de {{ $participant->name }}</h1>
    <p>{{ $group->name }}</p>

    @error('invite')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror

    @if (session('invite_status'))
        <p class="notice" role="status">{{ session('invite_status') }}</p>
    @endif

    @if ($participant->identity_id)
        <p>Conta verificada e participação vinculada.</p>
        @if ($participant->identity?->email)
            <p>Para entrar, o participante solicita um link com o endereço {{ $participant->masked_email }} em <a href="{{ route('pwa.participant', absolute: false) }}">Meu Amigo Secreto</a>. O link é enviado ao titular.</p>
        @else
            <p>O titular usa o celular verificado em <a href="{{ route('participant.identity', absolute: false) }}">Acesso do participante</a>, quando a confirmação por WhatsApp estiver habilitada.</p>
        @endif
    @elseif ($needsReplacement)
        <p class="notice">Substitua o convite anterior para vincular o novo código ao contato autorizado.</p>
    @elseif ($participant->hasActiveInvite())
        <p>Convite ativo até <time datetime="{{ $participant->invite_expires_at->toIso8601String() }}">{{ $participant->invite_expires_at->format('d/m/Y H:i') }}</time>.</p>
    @elseif ($participant->invite_expires_at)
        <p>Convite vencido.</p>
    @else
        <p>Sem convite ativo.</p>
    @endif

    @if ($verified && !$participant->identity_id)
        <p>{{ $requiresEmail ? 'A pessoa precisa confirmar o ingresso pelo e-mail cadastrado.' : 'A pessoa precisa confirmar o contato autorizado para esta participação.' }}</p>
    @endif

    @if ($qr)
        <div class="section">
            <p>Envie o link, o QR ou o código somente para {{ $participant->name }}. Você pode voltar aqui para copiá-los enquanto o convite estiver ativo.</p>
            <label for="invite-link">Link privado</label>
            <input id="invite-link" type="text" readonly value="{{ $url }}" spellcheck="false">
            <label for="invite-code">{{ $verified ? 'Código de ingresso' : 'Código de acesso' }}</label>
            <input id="invite-code" type="text" readonly value="{{ $code }}" spellcheck="false">
            <img class="qr" src="{{ $qr }}" alt="QR do convite">
            <div class="actions">
                <a class="button secondary" href="{{ $qr }}" download="convite-amigo-secreto.png">Baixar QR</a>
                @if ($whatsAppShareUrl)
                    <a class="button secondary" href="{{ $whatsAppShareUrl }}" target="_blank" rel="noopener noreferrer">Abrir conversa no WhatsApp</a>
                @endif
            </div>
        </div>
    @elseif (!$needsReplacement && $participant->hasActiveInvite())
        <p class="notice">Este convite foi emitido no formato anterior. Você pode substituí-lo para obter um link que fica disponível nesta tela.</p>
    @endif

    @if ($participant->hasActiveInvite())
        <p class="notice">Substituir ou revogar invalida o convite anterior.</p>
    @endif

    @unless ($participant->identity_id)
    <div class="actions">
        <form method="POST" action="{{ route('participants.invite.store', [$group, $participant], absolute: false) }}"
              @if($participant->hasActiveInvite()) onsubmit="return confirm('Substituir este convite?')" @endif>
            @csrf
            <button>{{ $participant->hasActiveInvite() ? 'Substituir convite' : 'Gerar convite' }}</button>
        </form>
        @if ($participant->pwa_access_hash)
            <form method="POST" action="{{ route('participants.invite.destroy', [$group, $participant], absolute: false) }}"
                  onsubmit="return confirm('Revogar este convite?')">
                @csrf
                @method('DELETE')
                <button class="danger">Revogar convite</button>
            </form>
        @endif
    </div>

    @endunless

    <a href="{{ route('groups.edit', $group, absolute: false) }}">← Voltar ao grupo</a>
</section>
@endsection
