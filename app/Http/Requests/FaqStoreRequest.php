<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FaqStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer'   => ['nullable', 'string'],
            'tag'      => ['nullable', 'string', 'max:100'],
            'status'   => ['required', 'boolean'],
            'user_id'  => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'question' => 'pergunta',
            'answer'   => 'resposta',
            'tag'      => 'tag',
            'status'   => 'status',
            'user_id'  => 'usuário',
        ];
    }

    public function messages(): array
    {
        return [
            'question.required' => 'O campo Pergunta é obrigatório.',
            'question.max'      => 'O campo Pergunta deve ter no máximo 255 caracteres.',
            'tag.max'           => 'O campo Tag deve ter no máximo 100 caracteres.',
            'status.required'   => 'O campo Status é obrigatório.',
            'status.boolean'    => 'O campo Status deve ser verdadeiro ou falso.',
            'user_id.integer'   => 'O campo Usuário deve ser um número inteiro.',
            'user_id.min'       => 'O campo Usuário deve ser um ID válido.',
        ];
    }
}
