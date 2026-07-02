<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\FaqIndexRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FaqIndexRequestTest extends TestCase
{
    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new FaqIndexRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new FaqIndexRequest())->authorize());
    }

    public function test_dados_vazios_passam(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_dados_validos_passam(): void
    {
        $validator = $this->makeValidator([
            'question' => 'Como emitir boleto?',
            'tag'      => 'financeiro',
            'status'   => 'inativo',
            'orderBy'  => 'pergunta',
            'order'    => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function dadosInvalidos(): array
    {
        return [
            'question acima de 255' => [['question' => str_repeat('a', 256)], 'question'],
            'question nao string'   => [['question' => 123], 'question'],
            'tag acima de 100'      => [['tag' => str_repeat('a', 101)], 'tag'],
            'status invalido'       => [['status' => 'pendente'], 'status'],
            'orderBy invalido'      => [['orderBy' => 'id'], 'orderBy'],
            'order invalido'        => [['order' => 'aleatorio'], 'order'],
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
        $request = FaqIndexRequest::create('/faqs', 'GET');

        $this->assertSame([
            'question' => '',
            'tag'      => '',
            'status'   => '',
            'orderBy'  => 'created',
            'order'    => 'desc',
        ], $request->filters());
    }

    public function test_filters_retorna_valores_informados(): void
    {
        $request = FaqIndexRequest::create('/faqs', 'GET', [
            'question' => 'Como?',
            'tag'      => 'geral',
            'status'   => 'ativo',
            'orderBy'  => 'pergunta',
            'order'    => 'asc',
        ]);

        $this->assertSame([
            'question' => 'Como?',
            'tag'      => 'geral',
            'status'   => 'ativo',
            'orderBy'  => 'pergunta',
            'order'    => 'asc',
        ], $request->filters());
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new FaqIndexRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
