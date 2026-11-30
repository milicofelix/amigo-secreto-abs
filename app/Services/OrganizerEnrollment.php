<?php

namespace App\Services;

use App\Jobs\SendOrganizerRequestNotice;
use App\Models\OrganizerRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizerEnrollment
{
    public function submit(string $name, string $email): void
    {
        if ($this->account($email)->where('is_organizer', true)->exists()) {
            return;
        }

        $application = OrganizerRequest::firstOrCreate(['email' => $email], [
            'name' => $name, 'status' => OrganizerRequest::EMAIL,
        ]);

        $this->change($application->id, function (OrganizerRequest $current) {
            if ($current->status !== OrganizerRequest::EMAIL) {
                return false;
            }

            if (!$current->link_expires_at?->isFuture()) {
                $this->issue($current, 'confirm');
            } else {
                $current->forceFill(['pending_notice' => 'confirm', 'notice_due_at' => now(), 'notice_attempts' => 0])->save();
            }

            return true;
        });
    }

    public function decide(int $id, User $reviewer, bool $approve): void
    {
        $this->change($id, function (OrganizerRequest $current) use ($reviewer, $approve) {
            if ($current->status !== OrganizerRequest::REVIEW || !$current->verified_at) {
                throw ValidationException::withMessages(['decision' => 'Esta solicitação já foi analisada ou aguarda confirmação do e-mail.']);
            }

            $current->forceFill([
                'status' => $approve ? OrganizerRequest::APPROVED : OrganizerRequest::REJECTED,
                'decided_by' => $reviewer->id,
                'decided_at' => now(),
            ]);
            $this->issue($current, $approve ? 'activate' : 'reject');

            return true;
        });
    }

    public function resend(int $id): void
    {
        $this->change($id, function (OrganizerRequest $current) {
            if ($current->status === OrganizerRequest::APPROVED) {
                $this->issue($current, 'activate');
            } elseif ($current->status === OrganizerRequest::REJECTED && $current->pending_notice === 'reject' && !$current->notice_due_at) {
                $this->issue($current, 'reject');
            } else {
                throw ValidationException::withMessages(['decision' => 'O reenvio está indisponível para este pedido.']);
            }

            return true;
        });
    }

    public function redeem(int $id, string $stage, string $token, array $input): void
    {
        DB::transaction(function () use ($id, $stage, $token, $input) {
            $current = OrganizerRequest::lockForUpdate()->find($id);
            $expected = $stage === 'confirm' ? OrganizerRequest::EMAIL : OrganizerRequest::APPROVED;
            if (!$current || $current->status !== $expected || !$current->notice_version
                || !$current->link_expires_at?->isFuture() || !hash_equals($this->token($current, $stage), $token)) {
                throw ValidationException::withMessages(['token' => 'Este link está inválido, expirado ou já foi utilizado.']);
            }

            if ($stage === 'confirm') {
                $current->forceFill(['status' => OrganizerRequest::REVIEW, 'verified_at' => now()]);
            } else {
                $this->activate($current, $input);
            }

            $current->forceFill([
                'notice_version' => null, 'link_expires_at' => null, 'pending_notice' => null, 'notice_due_at' => null,
            ])->save();
        }, 3);
    }

    public function token(OrganizerRequest $current, string $stage): string
    {
        return hash_hmac('sha256', "organizer:{$stage}:{$current->id}:{$current->notice_version}", config('app.key'));
    }

    public function dispatchNotice(OrganizerRequest $current): void
    {
        if (!$current->notice_version) {
            return;
        }

        try {
            SendOrganizerRequestNotice::dispatch($current->id, $current->notice_version);
        } catch (\Throwable) {
            Log::warning('Falha ao encaminhar um aviso de solicitação de organizador.');
        }
    }

    private function activate(OrganizerRequest $current, array $input): void
    {
        $account = $this->account($current->email)->lockForUpdate()->first();
        if (!$account) {
            Validator::make($input, ['password' => ['required', 'string', 'min:12', 'max:72', 'confirmed']],
                ['password.required' => 'Defina uma senha para ativar sua conta.', 'password.min' => 'Use pelo menos 12 caracteres.',
                    'password.max' => 'Use até 72 caracteres.', 'password.confirmed' => 'As senhas precisam ser iguais.'])->validate();

            if (strlen($input['password']) > 72) {
                throw ValidationException::withMessages(['password' => 'Use uma senha de até 72 bytes.']);
            }

            $account = new User(['name' => $current->name, 'email' => $current->email, 'password' => $input['password']]);
        }

        $account->forceFill(['is_organizer' => true, 'email_verified_at' => $account->email_verified_at ?? $current->verified_at])->save();
        $current->forceFill(['status' => OrganizerRequest::ACTIVE, 'activated_at' => now()]);
    }

    private function account(string $email)
    {
        return User::whereRaw('LOWER(email) = ?', [$email]);
    }

    private function issue(OrganizerRequest $current, string $notice): void
    {
        $current->forceFill([
            'notice_version' => (string) Str::uuid(),
            'link_expires_at' => match ($notice) {
                'confirm' => now()->addDay(), 'activate' => now()->addDays(2), default => null,
            },
            'pending_notice' => $notice,
            'notice_due_at' => now(),
            'notice_attempts' => 0,
        ])->save();
    }

    private function change(int $id, \Closure $operation): void
    {
        DB::transaction(function () use ($id, $operation) {
            $current = OrganizerRequest::lockForUpdate()->findOrFail($id);
            if ($operation($current)) {
                DB::afterCommit(fn () => $this->dispatchNotice($current));
            }
        }, 3);
    }
}
