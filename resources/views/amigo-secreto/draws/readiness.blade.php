<p class="mb-3">{{ $eligibleCount }} {{ $eligibleCount === 1 ? 'participante elegível' : 'participantes elegíveis' }} com presença confirmada.</p>
@if ($pendingCount)
    <p class="mb-3 as-field-error">{{ $pendingCount }} {{ $pendingCount === 1 ? 'participação pendente' : 'participações pendentes' }}. Resolva na <a href="#group-participants" class="underline">lista de participantes</a> antes de sortear.</p>
@elseif ($awaitingIdentityCount > 0)
    <p class="mb-3 as-field-error">Confira se cada participante confirmado tem e-mail ou celular próprio cadastrado, ou uma conta já verificada.</p>
@elseif ($eligibleCount < 2)
    <p class="mb-3 as-field-error">São necessários pelo menos dois participantes elegíveis com presença confirmada.</p>
@endif
@if ($verifyAfterDrawCount > 0)
    <p class="mb-3">Quem ainda não verificou a conta deverá confirmar o contato pelo convite individual para consultar o resultado.</p>
@endif
@if ($whatsappAccessUnavailable)
    <p class="mb-3">Quem só tem celular pode participar do sorteio. Com a confirmação por WhatsApp desativada, o organizador pode gerar um código de revelação de uso único após o sorteio.</p>
@endif
