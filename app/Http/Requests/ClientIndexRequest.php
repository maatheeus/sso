<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class ClientIndexRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name'    => ['nullable', 'string', 'max:255'],
            'status'  => ['nullable', 'in:ativo,inativo'],
            'produto' => ['nullable', 'integer', 'exists:produtos,id'],
            'orderBy' => ['nullable', 'in:created,nome'],
            'order'   => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        return [
            'name'    => $this->sanitizeValue($this->input('name', '')),
            'status'  => $this->input('status', ''),
            'produto' => $this->input('produto', ''),
            'orderBy' => $this->input('orderBy', 'created'),
            'order'   => $this->input('order', 'desc'),
        ];
    }
}
