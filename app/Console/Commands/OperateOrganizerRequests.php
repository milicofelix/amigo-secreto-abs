<?php

namespace App\Console\Commands;

use App\Models\OrganizerRequest;
use App\Services\OrganizerEnrollment;
use Illuminate\Console\Command;

class OperateOrganizerRequests extends Command
{
    protected $signature = 'amigo-secreto:solicitacoes-organizador {action : avisos ou limpar}';

    protected $description = 'Retoma avisos e aplica a retenção das solicitações de organizador';

    public function handle(OrganizerEnrollment $enrollment): int
    {
        return match ($this->argument('action')) {
            'avisos' => $this->dispatchNotices($enrollment),
            'limpar' => $this->prune(),
            default => self::INVALID,
        };
    }

    private function dispatchNotices(OrganizerEnrollment $enrollment): int
    {
        $due = OrganizerRequest::whereNotNull('pending_notice')->where('notice_due_at', '<=', now())
            ->orderBy('notice_due_at')->limit(100)->get();
        foreach ($due as $application) {
            $enrollment->dispatchNotice($application);
        }

        return self::SUCCESS;
    }

    private function prune(): int
    {
        OrganizerRequest::where('updated_at', '<', now()->subDays(180))->delete();

        return self::SUCCESS;
    }
}
