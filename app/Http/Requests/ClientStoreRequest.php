<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClientStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:50'],
            'photo'       => ['nullable', 'string', 'max:50'],
            'status'      => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'        => 'nome',
            'description' => 'descricao',
            'photo'       => 'foto',
            'status'      => 'status',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'   => 'O campo Nome é obrigatório.',
            'name.max'        => 'O campo Nome deve ter no máximo 50 caracteres.',
            'description.max' => 'O campo Descrição deve ter no máximo 50 caracteres.',
            'photo.max'       => 'O campo Foto deve ter no máximo 50 caracteres.',
            'status.required' => 'O campo Status é obrigatório.',
            'status.boolean'  => 'O campo Status deve ser verdadeiro ou falso.',
        ];
    }
}
