<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class InformativeIndexRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'title'   => ['nullable', 'string', 'max:255'],
            'level'   => ['nullable', 'in:P,M,L'],
            'status'  => ['nullable', 'in:ativo,inativo'],
            'orderBy' => ['nullable', 'in:created,titulo'],
            'order'   => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        return [
            'title'   => $this->sanitizeValue($this->input('title', '')),
            'level'   => $this->input('level', ''),
            'status'  => $this->input('status', ''),
            'orderBy' => $this->input('orderBy', 'created'),
            'order'   => $this->input('order', 'desc'),
        ];
    }
}
