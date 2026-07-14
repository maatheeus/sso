<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Models\ClientSystem;
use Illuminate\Foundation\Http\FormRequest;

class ClientSystemToggleStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        /** @var ClientSystem $system */
        $system     = $this->route('system');
        $activating = !$system->status;

        return [
            'activation_deadline' => [
                $activating ? 'required' : 'nullable',
                'date',
                'after_or_equal:' . now()->toDateString(),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'activation_deadline' => 'Prazo de Ativação',
        ];
    }
}
