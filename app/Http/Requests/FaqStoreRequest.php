<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class FaqStoreRequest extends FormRequest
{
    use SanitizesInput;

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
            'question' => 'Pergunta',
            'answer'   => 'Resposta',
            'tag'      => 'Tag',
            'status'   => 'Status',
            'user_id'  => 'Usuário',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.min' => 'O campo Usuário deve ser um ID válido.',
        ];
    }
}
