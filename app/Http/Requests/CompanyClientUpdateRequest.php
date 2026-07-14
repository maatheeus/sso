<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class CompanyClientUpdateRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $companyId = $this->route('client')?->id;

        return [
            'nome_fantasia' => ['required', 'string', 'max:255'],
            'cnpj'          => ['nullable', 'string', 'max:50', 'unique:empresas_clientes,cnpj,' . $companyId],
            'status'        => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nome_fantasia' => 'Nome Fantasia',
            'cnpj'          => 'CNPJ',
            'status'        => 'Status',
        ];
    }
}
