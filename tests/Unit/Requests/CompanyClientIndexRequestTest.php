<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\CompanyClientIndexRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CompanyClientIndexRequestTest extends TestCase
{
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new CompanyClientIndexRequest())->authorize());
    }

    public function test_filters_returns_defaults_when_no_input(): void
    {
        $request = CompanyClientIndexRequest::create('/clients', 'GET');
        $request->setContainer(app());

        $this->assertSame([
            'name'   => '',
            'status' => '',
            'order'  => 'asc',
        ], $request->filters());
    }

    public function test_filters_returns_provided_values(): void
    {
        $request = CompanyClientIndexRequest::create('/clients', 'GET', [
            'name'   => 'Empresa',
            'status' => 'ativo',
            'order'  => 'desc',
        ]);
        $request->setContainer(app());

        $this->assertSame([
            'name'   => 'Empresa',
            'status' => 'ativo',
            'order'  => 'desc',
        ], $request->filters());
    }

    public function test_valid_status_and_order_pass(): void
    {
        $request = new CompanyClientIndexRequest();

        $validator = Validator::make(['status' => 'ativo', 'order' => 'asc'], $request->rules());

        $this->assertFalse($validator->fails());
    }

    public function test_invalid_status_fails(): void
    {
        $request = new CompanyClientIndexRequest();

        $validator = Validator::make(['status' => 'x'], $request->rules());

        $this->assertTrue($validator->fails());
    }

    public function test_invalid_order_fails(): void
    {
        $request = new CompanyClientIndexRequest();

        $validator = Validator::make(['order' => 'sideways'], $request->rules());

        $this->assertTrue($validator->fails());
    }
}
