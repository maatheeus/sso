<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class InformativeTypeStoreRequest extends FormRequest
{
    use SanitizesInput;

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
