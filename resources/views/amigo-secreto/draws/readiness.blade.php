<p class="mb-3">{{ $eligibleCount }} {{ $eligibleCount === 1 ? 'participante elegível' : 'participantes elegíveis' }} com presença confirmada.</p>
@if ($pendingCount)
    <p class="mb-3 as-field-error">{{ $pendingCount }} {{ $pendingCount === 1 ? 'participação pendente' : 'participações pendentes' }}. Resolva na <a href="#group-participants" class="underline">lista de participantes</a> antes de sortear.</p>
@elseif ($awaitingIdentityCount > 0)
    <p class="mb-3 as-field-error">Participantes confirmados ainda precisam verificar o contato pelo convite individual.</p>
@elseif ($eligibleCount < 2)
    <p class="mb-3 as-field-error">São necessários pelo menos dois participantes elegíveis com presença confirmada.</p>
@endif
