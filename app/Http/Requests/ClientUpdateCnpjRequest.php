<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class ClientUpdateCnpjRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'cnpj' => ['required', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'cnpj' => 'CNPJ',
        ];
    }
}
