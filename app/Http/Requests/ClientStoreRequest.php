<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class ClientStoreRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'company_client_id'   => ['nullable', 'integer', 'exists:empresas_clientes,id'],
            'product_id'          => ['nullable', 'integer', 'exists:produtos,id'],
            'company_code'        => ['nullable', 'string', 'max:10'],
            'description'         => ['nullable', 'string', 'max:50'],
            'cnpj'                => ['nullable', 'string', 'max:50'],
            'database_name'       => ['required', 'string', 'max:100'],
            'host'                => ['nullable', 'string', 'max:50'],
            'driver'              => ['nullable', 'in:mssql,mysqli,postgre,postgres'],
            'username'            => ['required', 'string', 'max:100'],
            'password'            => ['required', 'string', 'max:100'],
            'master_user'         => ['nullable', 'string', 'max:10'],
            'status'              => ['required', 'boolean'],
            'internal'            => ['required', 'boolean'],
            'client_url'          => ['nullable', 'string', 'max:255'],
            'activation_deadline' => ['nullable', 'date'],
            'block_date'          => ['nullable', 'date'],
            'activation_note'     => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_client_id'   => 'Empresa Cliente',
            'product_id'          => 'Produto',
            'company_code'        => 'Código da Empresa',
            'description'         => 'Descrição',
            'cnpj'                => 'CNPJ',
            'database_name'       => 'Nome do Banco',
            'host'                => 'Host',
            'driver'              => 'Driver',
            'username'            => 'Usuário',
            'password'            => 'Senha',
            'master_user'         => 'Usuário Master',
            'status'              => 'Status',
            'internal'            => 'Interno',
            'client_url'          => 'URL do Cliente',
            'activation_deadline' => 'Prazo de Ativação',
            'block_date'          => 'Data de Bloqueio',
            'activation_note'     => 'Observação de Ativação',
        ];
    }
}
