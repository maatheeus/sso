<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Models\ClientSystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientSystemBulkToggleStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $company = $this->route('client');
        $ids     = array_map('intval', (array) $this->input('system_ids', []));

        $activatingAny = ClientSystem::query()
            ->where('empresas_clientes_id', $company?->id)
            ->whereIn('id', $ids)
            ->where('status', 0)
            ->exists();

        return [
            'system_ids'   => ['required', 'array', 'min:1'],
            'system_ids.*' => [
                'integer',
                Rule::exists('banco', 'id')->where('empresas_clientes_id', $company?->id),
            ],
            'activation_deadline' => [
                $activatingAny ? 'required' : 'nullable',
                'date',
                'after_or_equal:' . now()->toDateString(),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'system_ids'          => 'Sistemas',
            'system_ids.*'        => 'Sistema',
            'activation_deadline' => 'Prazo de Ativação',
        ];
    }
}
