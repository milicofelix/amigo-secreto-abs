<section class="as-panel as-management-history">
    <h2><span aria-hidden="true">☷</span> Histórico do sorteio</h2>
    <div class="as-management-history-grid">
        @if ($drawHistory->isNotEmpty())
            <div>
                <ul class="mb-5 divide-y" aria-label="Sorteios registrados">
                    @foreach ($drawHistory as $entry)
                        <li class="py-2">
                            <strong>Sorteio #{{ $entry->id }}</strong>
                            <span class="ml-2">{{ $entry->cancelled_at ? 'Cancelado' : 'Confirmado' }}</span>
                            <span class="ml-2 text-sm text-gray-600">{{ $entry->pair_snapshots_count }} {{ $entry->pair_snapshots_count === 1 ? 'par preservado' : 'pares preservados' }}</span>
                            @foreach ($notificationCounts->get($entry->id, collect())->groupBy('channel') as $channel => $notices)
                                @php
                                    $counts = $notices->pluck('total', 'status');
                                @endphp
                                <p class="mt-1 text-sm text-gray-700">
                                    <strong>{{ $channel === 'email' ? 'E-mail' : 'Push' }}</strong> ·
                                    {{ $counts->get('pending', 0) }} pendente(s) ·
                                    {{ $counts->get('accepted', 0) }} aceito(s) pelo transporte ·
                                    {{ $counts->get('discarded', 0) }} descartado(s) ·
                                    {{ $counts->get('failed', 0) }} com falha
                                </p>
                            @endforeach
                        </li>
                    @endforeach
                </ul>
                @if ($drawHistory->hasPages())
                    {{ $drawHistory->withQueryString()->links() }}
                @endif
            </div>
        @endif
        <div>
            <ol class="divide-y" aria-label="Eventos do sorteio">
                @forelse ($history as $event)
                    <li class="py-2">
                        <time datetime="{{ $event->created_at->toIso8601String() }}" class="text-sm text-gray-600">
                            {{ $event->created_at->format('d/m/Y H:i') }}
                        </time>
                        <span class="ml-2 font-semibold">Sorteio #{{ $event->draw_id }} · {{ match ($event->type) {
                            'confirmed' => 'Sorteio confirmado',
                            'cancelled' => 'Sorteio cancelado',
                            'email_sent' => 'Aviso por e-mail processado',
                            'email_failed' => 'Falha no aviso por e-mail',
                            'push_sent' => 'Aviso push aceito pelo serviço',
                            'push_failed' => 'Falha no aviso push',
                            'push_expired' => 'Inscrição de push expirada',
                            'notification_dispatch_failed' => 'Falha ao iniciar aviso por '.($event->details['channel'] === 'email' ? 'e-mail' : 'push'),
                            default => 'Evento de sorteio',
                        } }}</span>
                        @if ($event->actor)
                            <span class="text-sm text-gray-600">({{ $event->actor->name }})</span>
                        @endif
                        @if ($event->type === 'cancelled')
                            <p class="mt-1 whitespace-pre-wrap break-words text-gray-700">{{ $event->details['reason'] }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-gray-600">Nenhum evento registrado.</li>
                @endforelse
            </ol>
            @if ($history->hasPages())
                {{ $history->withQueryString()->links() }}
            @endif
        </div>
    </div>
</section>
