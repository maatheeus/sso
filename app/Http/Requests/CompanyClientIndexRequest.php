<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class CompanyClientIndexRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name'   => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:ativo,inativo'],
            'order'  => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        return [
            'name'   => $this->sanitizeValue($this->input('name', '')),
            'status' => $this->input('status', ''),
            'order'  => $this->input('order', 'asc'),
        ];
    }
}
