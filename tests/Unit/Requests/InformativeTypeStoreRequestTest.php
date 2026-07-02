<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\InformativeTypeStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InformativeTypeStoreRequestTest extends TestCase
{
    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new InformativeTypeStoreRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeTypeStoreRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
    {
        $this->assertFalse($this->makeValidator(self::dadosValidos())->fails());
    }

    public function test_somente_obrigatorios_passam(): void
    {
        $validator = $this->makeValidator([
            'description' => 'Comunicado geral',
            'status'      => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function camposObrigatorios(): array
    {
        return [
            'description' => ['description'],
            'status'      => ['status'],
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
            'description acima de 255' => ['description', str_repeat('a', 256)],
            'description nao string'   => ['description', 123],
            'initials acima de 2'      => ['initials', 'ABC'],
            'status nao booleano'      => ['status', 'ativo'],
            'status numero invalido'   => ['status', 2],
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

    public function test_mensagens_de_erro_usam_atributos_customizados(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Descrição', $validator->errors()->first('description'));
        $this->assertStringContainsString('Status', $validator->errors()->first('status'));
    }

    public function test_attributes_mapeia_todos_os_campos(): void
    {
        $this->assertSame([
            'description' => 'Descrição',
            'initials'    => 'Sigla',
            'status'      => 'Status',
        ], (new InformativeTypeStoreRequest())->attributes());
    }

    private static function dadosValidos(): array
    {
        return [
            'description' => 'Comunicado geral',
            'initials'    => 'CG',
            'status'      => '1',
        ];
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new InformativeTypeStoreRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
