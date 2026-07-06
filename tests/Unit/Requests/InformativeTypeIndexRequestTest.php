<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\InformativeTypeIndexRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InformativeTypeIndexRequestTest extends TestCase
{
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new InformativeTypeIndexRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeTypeIndexRequest())->authorize());
    }

    public function test_empty_data_passes(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_valid_data_passes(): void
    {
        $validator = $this->makeValidator([
            'description' => 'Comunicado geral',
            'initials'    => 'CG',
            'status'      => 'ativo',
            'orderBy'     => 'descricao',
            'order'       => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function invalidData(): array
    {
        return [
            'description above 255'    => [['description' => str_repeat('a', 256)], 'description'],
            'description not a string' => [['description' => 123], 'description'],
            'initials above 2'         => [['initials' => 'ABC'], 'initials'],
            'invalid status'           => [['status' => 'pendente'], 'status'],
            'invalid orderBy'          => [['orderBy' => 'id'], 'orderBy'],
            'invalid order'            => [['order' => 'aleatorio'], 'order'],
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
        $request = InformativeTypeIndexRequest::create('/informative-types', 'GET');

        $this->assertSame([
            'description' => '',
            'initials'    => '',
            'status'      => '',
            'orderBy'     => 'created',
            'order'       => 'desc',
        ], $request->filters());
    }

    public function test_filters_returns_provided_values(): void
    {
        $request = InformativeTypeIndexRequest::create('/informative-types', 'GET', [
            'description' => 'Aviso',
            'initials'    => 'AV',
            'status'      => 'inativo',
            'orderBy'     => 'descricao',
            'order'       => 'asc',
        ]);

        $this->assertSame([
            'description' => 'Aviso',
            'initials'    => 'AV',
            'status'      => 'inativo',
            'orderBy'     => 'descricao',
            'order'       => 'asc',
        ], $request->filters());
    }

    public function test_filters_sanitizes_html_tags_and_whitespace(): void
    {
        $request = InformativeTypeIndexRequest::create('/informative-types', 'GET', [
            'description' => '  <b>Aviso</b>  ',
            'initials'    => '  <i>AV</i>  ',
        ]);

        $filters = $request->filters();

        $this->assertSame('Aviso', $filters['description']);
        $this->assertSame('AV', $filters['initials']);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new InformativeTypeIndexRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
