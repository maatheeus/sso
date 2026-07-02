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
    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new InformativeIndexRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeIndexRequest())->authorize());
    }

    public function test_dados_vazios_passam(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public static function niveisValidos(): array
    {
        return [
            'nivel P' => ['P'],
            'nivel M' => ['M'],
            'nivel L' => ['L'],
        ];
    }

    #[DataProvider('niveisValidos')]
    public function test_dados_validos_passam(string $nivel): void
    {
        $validator = $this->makeValidator([
            'title'   => 'Manutenção programada',
            'level'   => $nivel,
            'status'  => 'ativo',
            'orderBy' => 'titulo',
            'order'   => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function dadosInvalidos(): array
    {
        return [
            'title acima de 255' => [['title' => str_repeat('a', 256)], 'title'],
            'title nao string'   => [['title' => 123], 'title'],
            'level invalido'     => [['level' => 'X'], 'level'],
            'status invalido'    => [['status' => 'pendente'], 'status'],
            'orderBy invalido'   => [['orderBy' => 'id'], 'orderBy'],
            'order invalido'     => [['order' => 'aleatorio'], 'order'],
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
        $request = InformativeIndexRequest::create('/informatives', 'GET');

        $this->assertSame([
            'title'   => '',
            'level'   => '',
            'status'  => '',
            'orderBy' => 'created',
            'order'   => 'desc',
        ], $request->filters());
    }

    public function test_filters_retorna_valores_informados(): void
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

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new InformativeIndexRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
