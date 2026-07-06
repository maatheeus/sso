<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Support\Collection;

class ProductRepository
{
    private const CACHE_KEY = 'products_all';

    private const CACHE_TTL = 3600;

    public function all(): Collection
    {
        $data = cache()->remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return Product::where('status', 1)->orderBy('nome')->get(['id', 'nome'])->toArray();
        });

        return Product::hydrate($data);
    }
}
