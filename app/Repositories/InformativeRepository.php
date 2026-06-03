<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\InformativeDTO;
use App\Models\Informative;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class InformativeRepository
{
    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Informative::query()
            ->with(['companyClient', 'flexTable', 'informativeType', 'product'])
            ->when(!empty($filters['title']), fn (Builder $query) => $query->where('titulo', 'like', '%' . $filters['title'] . '%'))
            ->when(!empty($filters['level']), fn (Builder $query) => $query->where('nivel', $filters['level']))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'titulo',
                fn (Builder $query) => $query->orderBy('titulo', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
                fn (Builder $query) => $query->orderBy('created', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc')
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createInformative(InformativeDTO $data): Informative
    {
        $informative = new Informative();
        $this->fillInformative($informative, $data, true);
        $informative->save();

        return $informative;
    }

    public function updateInformative(Informative $informative, InformativeDTO $data): Informative
    {
        $this->fillInformative($informative, $data);
        $informative->save();

        return $informative;
    }

    private function fillInformative(Informative $informative, InformativeDTO $data, bool $isNew = false): void
    {
        $informative->fill([
            'nivel'                => $data->level,
            'titulo'               => $data->title,
            'texto'                => $data->text,
            'status'               => $data->status,
            'tipo_informativo_id'  => $data->informativeTypeId,
            'tabelas_flex_id'      => $data->flexTableId,
            'produtos_id'          => $data->productId,
            'empresas_clientes_id' => $data->clientCompanyId,
            'data_inicio'          => $data->startDate,
            'data_fim'             => $data->endDate,
            'periodicidade_dias'   => $data->periodicityDays,
        ]);

        if ($isNew) {
            $informative->created = now();
        }
    }
}
