<?php

declare(strict_types = 1);

namespace App\Http\Requests;

class ClientUpdateRequest extends ClientStoreRequest
{
    /**
     * A edição não expõe os dados de conexão (nome do banco, host, driver,
     * usuário, senha, usuário master) — esses campos permanecem intocados.
     */
    public function rules(): array
    {
        return [
            'company_client_id'   => ['nullable', 'integer', 'exists:empresas_clientes,id'],
            'product_id'          => ['nullable', 'integer', 'exists:produtos,id'],
            'company_code'        => ['nullable', 'string', 'max:10'],
            'description'         => ['nullable', 'string', 'max:50'],
            'cnpj'                => ['nullable', 'string', 'max:50'],
            'status'              => ['required', 'boolean'],
            'internal'            => ['required', 'boolean'],
            'client_url'          => ['nullable', 'string', 'max:255'],
            'activation_deadline' => ['nullable', 'date'],
            'block_date'          => ['nullable', 'date'],
            'activation_note'     => ['nullable', 'string'],
        ];
    }
}
