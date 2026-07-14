<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\ClientSystemDTO;
use App\Models\ClientSystem;
use App\Models\CompanyClient;

readonly class ClientSystemRepository
{
    public function createSystem(CompanyClient $company, ClientSystemDTO $data): ClientSystem
    {
        $system                       = new ClientSystem();
        $system->empresas_clientes_id = $company->id;
        $this->fillSystem($system, $data, true);
        $system->save();

        return $system;
    }

    public function updateSystem(ClientSystem $system, ClientSystemDTO $data): ClientSystem
    {
        $this->fillSystem($system, $data);
        $system->save();

        return $system;
    }

    public function toggleStatus(ClientSystem $system, ?string $activationDeadline = null): ClientSystem
    {
        $activating     = !$system->status;
        $system->status = $activating ? 1 : 0;

        if ($activating && $activationDeadline !== null) {
            $system->prazo_ativacao = $activationDeadline;
        }

        $system->save();

        return $system;
    }

    public function toggleManyStatus(CompanyClient $company, array $systemIds, ?string $activationDeadline = null): int
    {
        $systems = ClientSystem::query()
            ->where('empresas_clientes_id', $company->id)
            ->whereIn('id', $systemIds)
            ->get();

        foreach ($systems as $system) {
            $this->toggleStatus($system, $activationDeadline);
        }

        return $systems->count();
    }

    private function fillSystem(ClientSystem $system, ClientSystemDTO $data, bool $isNew = false): void
    {
        $system->fill([
            'produtos_id'         => $data->productId,
            'codigo_empresa'      => $data->companyCode,
            'descricao'           => $data->description,
            'status'              => $data->status,
            'interno'             => $data->internal,
            'url_cliente'         => $data->clientUrl,
            'prazo_ativacao'      => $data->activationDeadline,
            'data_bloquear'       => $data->blockDate,
            'observacao_ativacao' => $data->activationNote,
        ]);

        if ($isNew) {
            $system->fill([
                'nome_banco'     => $data->databaseName,
                'host'           => $data->host,
                'driver_db'      => $data->driver,
                'usuario'        => $data->username,
                'usuario_master' => $data->masterUser,
            ]);
            $system->senha   = (string) $data->password;
            $system->created = now();
        }
    }
}
