<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class FaqIndexRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'question' => ['nullable', 'string', 'max:255'],
            'tag'      => ['nullable', 'string', 'max:100'],
            'status'   => ['nullable', 'in:ativo,inativo'],
            'orderBy'  => ['nullable', 'in:created,pergunta'],
            'order'    => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        return [
            'question' => $this->sanitizeValue($this->input('question', '')),
            'tag'      => $this->sanitizeValue($this->input('tag', '')),
            'status'   => $this->input('status', ''),
            'orderBy'  => $this->input('orderBy', 'created'),
            'order'    => $this->input('order', 'desc'),
        ];
    }
}
