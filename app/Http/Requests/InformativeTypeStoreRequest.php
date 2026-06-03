<?php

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
            'description' => 'descrição',
            'initials'    => 'sigla',
            'status'      => 'status',
        ];
    }

    public function messages(): array
    {
        return [
            'description.required' => 'O campo Descrição é obrigatório.',
            'description.max'      => 'O campo Descrição deve ter no máximo 255 caracteres.',
            'initials.max'         => 'O campo Sigla deve ter no máximo 2 caracteres.',
            'status.required'      => 'O campo Status é obrigatório.',
            'status.boolean'       => 'O campo Status deve ser verdadeiro ou falso.',
        ];
    }
}
