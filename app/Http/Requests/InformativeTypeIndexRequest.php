<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class InformativeTypeIndexRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'description' => ['nullable', 'string', 'max:255'],
            'initials'    => ['nullable', 'string', 'max:2'],
            'status'      => ['nullable', 'in:ativo,inativo'],
            'orderBy'     => ['nullable', 'in:created,descricao'],
            'order'       => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        return [
            'description' => $this->sanitizeValue($this->input('description', '')),
            'initials'    => $this->sanitizeValue($this->input('initials', '')),
            'status'      => $this->input('status', ''),
            'orderBy'     => $this->input('orderBy', 'created'),
            'order'       => $this->input('order', 'desc'),
        ];
    }
}
