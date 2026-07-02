<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InformativeTypeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'initials'    => ['nullable', 'string', 'max:2'],
            'status'      => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'description' => 'Descrição',
            'initials'    => 'Sigla',
            'status'      => 'Status',
        ];
    }
}
