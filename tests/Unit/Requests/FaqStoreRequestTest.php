<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\FaqStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FaqStoreRequestTest extends TestCase
{
    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new FaqStoreRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new FaqStoreRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
    {
        $validator = $this->makeValidator(self::dadosValidos());

        $this->assertFalse($validator->fails());
    }

    public function test_somente_obrigatorios_passam(): void
    {
        $validator = $this->makeValidator([
            'question' => 'Como emitir boleto?',
            'status'   => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function camposObrigatorios(): array
    {
        return [
            'question' => ['question'],
            'status'   => ['status'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_ausente_reprova(string $campo): void
    {
        $dados = self::dadosValidos();
        unset($dados[$campo]);

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public static function valoresInvalidos(): array
    {
        return [
            'question acima de 255'  => ['question', str_repeat('a', 256)],
            'question nao string'    => ['question', 123],
            'answer nao string'      => ['answer', ['x']],
            'tag acima de 100'       => ['tag', str_repeat('a', 101)],
            'status nao booleano'    => ['status', 'ativo'],
            'status numero invalido' => ['status', 2],
            'user_id nao inteiro'    => ['user_id', 'abc'],
            'user_id menor que 1'    => ['user_id', 0],
            'user_id negativo'       => ['user_id', -5],
        ];
    }

    #[DataProvider('valoresInvalidos')]
    public function test_valor_invalido_reprova(string $campo, mixed $valor): void
    {
        $dados         = self::dadosValidos();
        $dados[$campo] = $valor;

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public function test_mensagem_customizada_de_user_id_min(): void
    {
        $dados            = self::dadosValidos();
        $dados['user_id'] = 0;

        $validator = $this->makeValidator($dados);

        $this->assertSame(
            'O campo Usuário deve ser um ID válido.',
            $validator->errors()->first('user_id'),
        );
    }

    public function test_mensagens_de_erro_usam_atributos_customizados(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Pergunta', $validator->errors()->first('question'));
        $this->assertStringContainsString('Status', $validator->errors()->first('status'));
    }

    public function test_attributes_mapeia_todos_os_campos(): void
    {
        $this->assertSame([
            'question' => 'Pergunta',
            'answer'   => 'Resposta',
            'tag'      => 'Tag',
            'status'   => 'Status',
            'user_id'  => 'Usuário',
        ], (new FaqStoreRequest())->attributes());
    }

    public function test_messages_define_mensagem_de_user_id_min(): void
    {
        $this->assertSame(
            ['user_id.min' => 'O campo Usuário deve ser um ID válido.'],
            (new FaqStoreRequest())->messages(),
        );
    }

    private static function dadosValidos(): array
    {
        return [
            'question' => 'Como emitir boleto?',
            'answer'   => 'Acesse o menu financeiro.',
            'tag'      => 'financeiro',
            'status'   => '1',
            'user_id'  => 10,
        ];
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new FaqStoreRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
