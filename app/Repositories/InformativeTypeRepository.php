<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\InformativeTypeDTO;
use App\Models\InformativeType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class InformativeTypeRepository
{
    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return InformativeType::query()
            ->when(!empty($filters['description']), fn (Builder $query) => $query->where('descricao', 'like', '%' . $filters['description'] . '%'))
            ->when(!empty($filters['initials']), fn (Builder $query) => $query->where('sigla', 'like', '%' . $filters['initials'] . '%'))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'descricao',
                fn (Builder $query) => $query->orderBy('descricao', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
                fn (Builder $query) => $query->orderBy('created', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc')
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createInformativeType(InformativeTypeDTO $data): InformativeType
    {
        $informativeType = new InformativeType();
        $this->fillInformativeType($informativeType, $data, true);
        $informativeType->save();

        return $informativeType;
    }

    public function updateInformativeType(InformativeType $informativeType, InformativeTypeDTO $data): InformativeType
    {
        $this->fillInformativeType($informativeType, $data);
        $informativeType->save();

        return $informativeType;
    }

    private function fillInformativeType(InformativeType $informativeType, InformativeTypeDTO $data, bool $isNew = false): void
    {
        $informativeType->fill([
            'descricao' => $data->description,
            'sigla'     => $data->initials,
            'status'    => $data->status,
        ]);

        if ($isNew) {
            $informativeType->created = now();
        }
    }
}
