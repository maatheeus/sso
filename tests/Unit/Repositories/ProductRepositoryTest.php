<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Models\Product;
use App\Repositories\ProductRepository;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class ProductRepositoryTest extends TestCase
{
    use CreatesDomainTables;

    private ProductRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->repository = app(ProductRepository::class);
    }

    public function test_all_returns_only_active_products_ordered_by_name(): void
    {
        Product::query()->forceCreate(['nome' => 'Zeta', 'status' => 1]);
        Product::query()->forceCreate(['nome' => 'Alfa', 'status' => 1]);
        Product::query()->forceCreate(['nome' => 'Inativo', 'status' => 0]);

        $result = $this->repository->all();

        $this->assertCount(2, $result);
        $this->assertSame(['Alfa', 'Zeta'], $result->pluck('nome')->all());
    }

    public function test_all_returns_empty_collection_without_active_products(): void
    {
        Product::query()->forceCreate(['nome' => 'Inativo', 'status' => 0]);

        $this->assertCount(0, $this->repository->all());
    }

    public function test_second_call_uses_cache(): void
    {
        Product::query()->forceCreate(['nome' => 'Produto', 'status' => 1]);

        $this->assertCount(1, $this->repository->all());

        Product::query()->forceCreate(['nome' => 'Fantasma', 'status' => 1]);

        $this->assertCount(1, $this->repository->all());
        $this->assertTrue(cache()->has('products_all'));
    }
}
