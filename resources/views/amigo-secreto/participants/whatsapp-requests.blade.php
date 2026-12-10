<div data-whatsapp-requests>
    @forelse ($assistedRequests as $accessRequest)
        <p data-whatsapp-request>Referência <strong>{{ $accessRequest['reference'] }}</strong> · Válido até {{ $accessRequest['expires']->format('H:i') }}</p>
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
        <p>Nenhum código pendente. No primeiro acesso, peça ao participante que abra o convite individual e solicite o código com o celular cadastrado.</p>
    @endforelse
    @if ($assistedRequests)
        <p>Confira a referência com o participante e envie a mensagem na conversa com o número cadastrado.</p>
    @endif
</div>
