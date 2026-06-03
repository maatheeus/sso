<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\FaqDTO;
use App\Models\Faq;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class FaqRepository
{
    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Faq::query()
            ->with('user')
            ->when(!empty($filters['question']), fn (Builder $query) => $query->where('pergunta', 'like', '%' . $filters['question'] . '%'))
            ->when(!empty($filters['tag']), fn (Builder $query) => $query->where('tag', 'like', '%' . $filters['tag'] . '%'))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'pergunta',
                fn (Builder $query) => $query->orderBy('pergunta', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
                fn (Builder $query) => $query->orderBy('created', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc')
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createFaq(FaqDTO $data): Faq
    {
        $faq = new Faq();
        $this->fillFaq($faq, $data, true);
        $faq->save();

        return $faq;
    }

    public function updateFaq(Faq $faq, FaqDTO $data): Faq
    {
        $this->fillFaq($faq, $data);
        $faq->save();

        return $faq;
    }

    private function fillFaq(Faq $faq, FaqDTO $data, bool $isNew = false): void
    {
        $faq->fill([
            'pergunta'   => $data->question,
            'resposta'   => $data->answer,
            'tag'        => $data->tag,
            'status'     => $data->status,
            'usuario_id' => $data->userId ?? auth()->id(),
        ]);

        if ($isNew) {
            $faq->created = now();
        }
    }
}
