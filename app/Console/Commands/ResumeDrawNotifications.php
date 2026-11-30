<?php

namespace App\Console\Commands;

use App\Models\AmigoSecreto\AsDraw;
use App\Models\AmigoSecreto\DrawNotification;
use App\Models\AmigoSecreto\Group;
use App\Services\DrawNotificationDelivery;
use Illuminate\Console\Command;

class ResumeDrawNotifications extends Command
{
    protected $signature = 'amigo-secreto:notificacoes
        {--draw= : Processa apenas este sorteio}
        {--retry-failed : Reabre os avisos com falha do sorteio informado}';

    protected $description = 'Encaminha avisos de sorteio pendentes e retentativas que já podem ser executadas';

    public function handle(DrawNotificationDelivery $delivery): int
    {
        $drawId = $this->option('draw');
        $retryFailed = $this->option('retry-failed');
        if (($drawId !== null && !ctype_digit((string) $drawId)) || ($retryFailed && !$drawId)) {
            $this->error('Informe --draw com o número do sorteio para reabrir avisos com falha.');

            return self::FAILURE;
        }

        if ($retryFailed) {
            $draw = AsDraw::active()->find($drawId);
            if (!$draw) {
                $this->error('O sorteio precisa estar ativo para reabrir avisos com falha.');

                return self::FAILURE;
            }

            $draw->group->withDrawLock(function (Group $group) use ($draw) {
                if ($group->draws()->active()->whereKey($draw->id)->exists()) {
                    $draw->notifications()->where('status', DrawNotification::FAILED)
                        ->update(['status' => DrawNotification::PENDING, 'attempts' => 0, 'retry_at' => null]);
                }
            });
        }

        $ready = DrawNotification::ready()->whereHas('draw', fn ($query) => $query->active())
            ->when($drawId, fn ($query) => $query->where('draw_id', $drawId))
            ->select('draw_id', 'channel')->distinct()->with('draw')->orderBy('draw_id')->limit(100)->get();

        foreach ($ready as $batch) {
            if ($batch->draw) {
                $delivery->dispatch($batch->draw, $batch->channel);
            }
        }

        $this->info($ready->count().' lote(s) de avisos encontrados para processamento.');

        return self::SUCCESS;
    }
}
