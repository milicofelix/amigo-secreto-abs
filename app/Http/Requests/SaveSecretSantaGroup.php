<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveSecretSantaGroup extends FormRequest
{
    protected $errorBag = 'groupDetails';

    protected function prepareForValidation(): void
    {
        $values = [];

        foreach (['budget_min', 'budget_max'] as $field) {
            $value = $this->input($field);
            if (!is_string($value)) {
                continue;
            }

            $amount = preg_replace('/\AR\$\h*/u', '', trim($value));
            if ($amount !== null && preg_match('/\A(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+)(?:,[0-9]{1,2})?\z/', $amount)) {
                $values[$field] = str_replace(',', '.', str_replace('.', '', $amount));
            } elseif ($amount !== null && preg_match('/\A[0-9]+\.[0-9]{1,2}\z/', $amount)) {
                $values[$field] = $amount;
            }
        }

        $this->merge($values);
    }

    public function rules(): array
    {
        $amount = ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'budget_min' => $amount,
            'budget_max' => $this->filled('budget_min') ? [...$amount, 'gte:budget_min'] : $amount,
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'event_location' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do grupo.',
            'budget_min.*' => 'Informe um valor mínimo válido em reais.',
            'budget_max.numeric' => 'Informe um valor máximo válido em reais.',
            'budget_max.min' => 'O valor máximo deve ser positivo ou zero.',
            'budget_max.max' => 'O valor máximo deve ser de até R$ 99.999.999,99.',
            'budget_max.decimal' => 'Use até duas casas decimais.',
            'budget_max.gte' => 'O valor máximo deve ser igual ou maior que o mínimo.',
            'event_date.date_format' => 'Informe uma data válida.',
        ];
    }
}
