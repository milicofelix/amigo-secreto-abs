<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Random\Randomizer;

class DrawMatcher
{
    public function match(Collection $participants, Collection $restrictions): array
    {
        return array_flip($this->solve($participants, $restrictions, new Randomizer));
    }

    public function check(Collection $participants, Collection $restrictions): void
    {
        $this->solve($participants, $restrictions);
    }

    private function solve(Collection $participants, Collection $restrictions, ?Randomizer $random = null): array
    {
        if ($participants->count() < 2) {
            $this->reject('São necessários pelo menos 2 participantes elegíveis com presença confirmada.');
        }

        $keys = $participants->modelKeys();
        $ids = $random?->shuffleArray($keys) ?? $keys;
        $blocked = $restrictions->groupBy('participant_id');
        $candidates = [];
        foreach ($ids as $giver) {
            $excluded = $blocked->get($giver, collect())->pluck('cannot_draw_id')->push($giver)->all();
            $available = array_values(array_diff($ids, $excluded));
            $candidates[$giver] = $random?->shuffleArray($available) ?? $available;
            if ($candidates[$giver] === []) {
                $this->reject($participants->find($giver)->name.' ficou sem destinatários possíveis. Ajuste suas restrições ou aguarde novas confirmações.');
            }
        }

        $assigned = [];
        foreach ($ids as $giver) {
            $visited = [];
            if (!$this->assign($giver, $candidates, $assigned, $visited)) {
                $conflicting = [$giver, ...array_values(array_intersect_key($assigned, $visited))];
                $names = $participants->only($conflicting)->pluck('name')->implode(', ');
                $this->reject("As restrições deixam estes participantes disputando os mesmos destinatários: {$names}. Ajuste as restrições dessas pessoas ou aguarde novas confirmações.");
            }
        }

        return $assigned;
    }

    private function assign(int $giver, array $candidates, array &$assigned, array &$visited): bool
    {
        foreach ($candidates[$giver] as $receiver) {
            if (isset($visited[$receiver])) {
                continue;
            }

            $visited[$receiver] = true;
            if (!isset($assigned[$receiver]) || $this->assign($assigned[$receiver], $candidates, $assigned, $visited)) {
                $assigned[$receiver] = $giver;

                return true;
            }
        }

        return false;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['draw' => $message]);
    }
}
