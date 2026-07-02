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
    public function test_authorize_retorna_true(): void
    {
        $this->assertTrue((new UserIndexRequest())->authorize());
    }

    public function test_dados_vazios_passam(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_dados_validos_passam(): void
    {
        $validator = $this->makeValidator([
            'name'    => 'Fulano',
            'status'  => 'ativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function dadosInvalidos(): array
    {
        return [
            'name acima de 255' => [['name' => str_repeat('a', 256)], 'name'],
            'name nao string'   => [['name' => 123], 'name'],
            'status invalido'   => [['status' => 'pendente'], 'status'],
            'orderBy invalido'  => [['orderBy' => 'id'], 'orderBy'],
            'order invalido'    => [['order' => 'aleatorio'], 'order'],
        ];
    }

    #[DataProvider('dadosInvalidos')]
    public function test_dados_invalidos_reprovam(array $dados, string $campo): void
    {
        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public function test_filters_retorna_padroes_quando_sem_entrada(): void
    {
        $request = UserIndexRequest::create('/users', 'GET');

        $this->assertSame([
            'name'    => '',
            'status'  => '',
            'orderBy' => 'created',
            'order'   => 'desc',
        ], $request->filters());
    }

    public function test_filters_retorna_valores_informados(): void
    {
        $request = UserIndexRequest::create('/users', 'GET', [
            'name'    => 'Fulano',
            'status'  => 'inativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ]);

        $this->assertSame([
            'name'    => 'Fulano',
            'status'  => 'inativo',
            'orderBy' => 'nome',
            'order'   => 'asc',
        ], $request->filters());
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new UserIndexRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
