<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\ClientIndexRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientIndexRequestTest extends TestCase
{
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new ClientIndexRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientIndexRequest())->authorize());
    }

    public function test_empty_data_passes(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_valid_data_passes(): void
    {
        $validator = $this->makeValidator([
            'name'    => 'Sample Client',
            'status'  => 'ativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function invalidData(): array
    {
        return [
            'name over 255'   => [['name' => str_repeat('a', 256)], 'name'],
            'name not string' => [['name' => 123], 'name'],
            'status invalid'  => [['status' => 'pendente'], 'status'],
            'orderBy invalid' => [['orderBy' => 'id'], 'orderBy'],
            'order invalid'   => [['order' => 'aleatorio'], 'order'],
        ];
    }

    #[DataProvider('invalidData')]
    public function test_invalid_data_fails(array $data, string $field): void
    {
        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_filters_returns_defaults_when_no_input(): void
    {
        $request = ClientIndexRequest::create('/clients', 'GET');

        $this->assertSame([
            'name'    => '',
            'status'  => '',
            'orderBy' => 'created',
            'order'   => 'desc',
        ], $request->filters());
    }

    public function test_filters_returns_provided_values(): void
    {
        $request = ClientIndexRequest::create('/clients', 'GET', [
            'name'    => 'Acme',
            'status'  => 'ativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ]);

        $this->assertSame([
            'name'    => 'Acme',
            'status'  => 'ativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ], $request->filters());
    }

    public function test_filters_sanitizes_html_tags_and_whitespace_from_name(): void
    {
        $request = ClientIndexRequest::create('/clients', 'GET', [
            'name' => '  <script>alert(1)</script>Acme  ',
        ]);

        $this->assertSame('alert(1)Acme', $request->filters()['name']);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new ClientIndexRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
