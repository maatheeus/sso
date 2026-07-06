<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\UserIndexRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserIndexRequestTest extends TestCase
{
    public function test_authorize_returns_true(): void
    {
        $this->assertTrue((new UserIndexRequest())->authorize());
    }

    public function test_empty_data_passes(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_valid_data_passes(): void
    {
        $validator = $this->makeValidator([
            'name'    => 'John',
            'status'  => 'ativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function invalidData(): array
    {
        return [
            'name above 255'    => [['name' => str_repeat('a', 256)], 'name'],
            'name not a string' => [['name' => 123], 'name'],
            'invalid status'    => [['status' => 'pendente'], 'status'],
            'invalid orderBy'   => [['orderBy' => 'id'], 'orderBy'],
            'invalid order'     => [['order' => 'aleatorio'], 'order'],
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
        $request = UserIndexRequest::create('/users', 'GET');

        $this->assertSame([
            'name'    => '',
            'status'  => '',
            'orderBy' => 'created',
            'order'   => 'desc',
        ], $request->filters());
    }

    public function test_filters_returns_provided_values(): void
    {
        $request = UserIndexRequest::create('/users', 'GET', [
            'name'    => 'John',
            'status'  => 'inativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ]);

        $this->assertSame([
            'name'    => 'John',
            'status'  => 'inativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ], $request->filters());
    }

    public function test_filters_sanitizes_html_tags_and_whitespace_from_name(): void
    {
        $request = UserIndexRequest::create('/users', 'GET', [
            'name' => '  <script>alert(1)</script>John  ',
        ]);

        $this->assertSame('alert(1)John', $request->filters()['name']);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new UserIndexRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
