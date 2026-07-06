<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\InformativeIndexRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InformativeIndexRequestTest extends TestCase
{
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new InformativeIndexRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeIndexRequest())->authorize());
    }

    public function test_empty_data_passes(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public static function validLevels(): array
    {
        return [
            'level P' => ['P'],
            'level M' => ['M'],
            'level L' => ['L'],
        ];
    }

    #[DataProvider('validLevels')]
    public function test_valid_data_passes(string $level): void
    {
        $validator = $this->makeValidator([
            'title'   => 'Manutenção programada',
            'level'   => $level,
            'status'  => 'ativo',
            'orderBy' => 'titulo',
            'order'   => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function invalidData(): array
    {
        return [
            'title over 255'   => [['title' => str_repeat('a', 256)], 'title'],
            'title not string' => [['title' => 123], 'title'],
            'level invalid'    => [['level' => 'X'], 'level'],
            'status invalid'   => [['status' => 'pendente'], 'status'],
            'orderBy invalid'  => [['orderBy' => 'id'], 'orderBy'],
            'order invalid'    => [['order' => 'aleatorio'], 'order'],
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
        $request = InformativeIndexRequest::create('/informatives', 'GET');

        $this->assertSame([
            'title'   => '',
            'level'   => '',
            'status'  => '',
            'orderBy' => 'created',
            'order'   => 'desc',
        ], $request->filters());
    }

    public function test_filters_returns_provided_values(): void
    {
        $request = InformativeIndexRequest::create('/informatives', 'GET', [
            'title'   => 'Aviso',
            'level'   => 'M',
            'status'  => 'inativo',
            'orderBy' => 'titulo',
            'order'   => 'asc',
        ]);

        $this->assertSame([
            'title'   => 'Aviso',
            'level'   => 'M',
            'status'  => 'inativo',
            'orderBy' => 'titulo',
            'order'   => 'asc',
        ], $request->filters());
    }

    public function test_filters_sanitizes_html_tags_and_whitespace_from_title(): void
    {
        $request = InformativeIndexRequest::create('/informatives', 'GET', [
            'title' => '  <script>alert(1)</script>Aviso  ',
        ]);

        $this->assertSame('alert(1)Aviso', $request->filters()['title']);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new InformativeIndexRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
