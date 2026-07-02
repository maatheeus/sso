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
    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new InformativeTypeIndexRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeTypeIndexRequest())->authorize());
    }

    public function test_dados_vazios_passam(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_dados_validos_passam(): void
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

    public static function dadosInvalidos(): array
    {
        return [
            'description acima de 255' => [['description' => str_repeat('a', 256)], 'description'],
            'description nao string'   => [['description' => 123], 'description'],
            'initials acima de 2'      => [['initials' => 'ABC'], 'initials'],
            'status invalido'          => [['status' => 'pendente'], 'status'],
            'orderBy invalido'         => [['orderBy' => 'id'], 'orderBy'],
            'order invalido'           => [['order' => 'aleatorio'], 'order'],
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
        $request = InformativeTypeIndexRequest::create('/informative-types', 'GET');

        $this->assertSame([
            'description' => '',
            'initials'    => '',
            'status'      => '',
            'orderBy'     => 'created',
            'order'       => 'desc',
        ], $request->filters());
    }

    public function test_filters_retorna_valores_informados(): void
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

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new InformativeTypeIndexRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
