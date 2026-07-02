<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\InformativeStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InformativeStoreRequestTest extends TestCase
{
    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new InformativeStoreRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeStoreRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
    {
        $this->assertFalse($this->makeValidator(self::dadosValidos())->fails());
    }

    public function test_somente_obrigatorios_passam(): void
    {
        $validator = $this->makeValidator([
            'level'               => 'M',
            'title'               => 'Aviso',
            'status'              => '0',
            'informative_type_id' => 0,
            'flex_table_id'       => 0,
            'product_id'          => 0,
            'client_company_id'   => 0,
        ]);

        $this->assertFalse($validator->fails());
    }

    public function test_data_final_igual_a_inicial_passa(): void
    {
        $dados               = self::dadosValidos();
        $dados['start_date'] = '2026-07-01';
        $dados['end_date']   = '2026-07-01';

        $this->assertFalse($this->makeValidator($dados)->fails());
    }

    public static function camposObrigatorios(): array
    {
        return [
            'level'               => ['level'],
            'title'               => ['title'],
            'status'              => ['status'],
            'informative_type_id' => ['informative_type_id'],
            'flex_table_id'       => ['flex_table_id'],
            'product_id'          => ['product_id'],
            'client_company_id'   => ['client_company_id'],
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
            'level fora da lista'             => ['level', 'X'],
            'title acima de 255'              => ['title', str_repeat('a', 256)],
            'title nao string'                => ['title', 123],
            'text nao string'                 => ['text', ['x']],
            'status nao booleano'             => ['status', 'ativo'],
            'informative_type_id nao inteiro' => ['informative_type_id', 'abc'],
            'informative_type_id negativo'    => ['informative_type_id', -1],
            'flex_table_id nao inteiro'       => ['flex_table_id', 'abc'],
            'flex_table_id negativo'          => ['flex_table_id', -1],
            'product_id nao inteiro'          => ['product_id', 'abc'],
            'product_id negativo'             => ['product_id', -1],
            'client_company_id nao inteiro'   => ['client_company_id', 'abc'],
            'client_company_id negativo'      => ['client_company_id', -1],
            'start_date invalida'             => ['start_date', 'nao-e-data'],
            'end_date invalida'               => ['end_date', 'nao-e-data'],
            'periodicity_days nao inteiro'    => ['periodicity_days', 'abc'],
            'periodicity_days negativo'       => ['periodicity_days', -1],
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

    public function test_data_final_anterior_a_inicial_reprova_com_mensagem_customizada(): void
    {
        $dados               = self::dadosValidos();
        $dados['start_date'] = '2026-07-10';
        $dados['end_date']   = '2026-07-01';

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'A Data Final deve ser igual ou posterior à Data Inicial.',
            $validator->errors()->first('end_date'),
        );
    }

    public function test_nivel_invalido_reprova_com_mensagem_customizada(): void
    {
        $dados          = self::dadosValidos();
        $dados['level'] = 'Z';

        $validator = $this->makeValidator($dados);

        $this->assertSame(
            'O campo Nível deve ser Principal, Menu ou Login.',
            $validator->errors()->first('level'),
        );
    }

    public function test_mensagens_de_erro_usam_atributos_customizados(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Título', $validator->errors()->first('title'));
        $this->assertStringContainsString('Tipo do Informativo', $validator->errors()->first('informative_type_id'));
    }

    public function test_attributes_mapeia_todos_os_campos(): void
    {
        $this->assertSame([
            'level'               => 'Nível',
            'title'               => 'Título',
            'text'                => 'Texto',
            'status'              => 'Status',
            'informative_type_id' => 'Tipo do Informativo',
            'flex_table_id'       => 'Tabela Flex',
            'product_id'          => 'Produto',
            'client_company_id'   => 'Empresa Cliente',
            'start_date'          => 'Data Inicial',
            'end_date'            => 'Data Final',
            'periodicity_days'    => 'Periodicidade em Dias',
        ], (new InformativeStoreRequest())->attributes());
    }

    public function test_messages_define_mensagens_customizadas(): void
    {
        $this->assertSame([
            'level.in'                => 'O campo Nível deve ser Principal, Menu ou Login.',
            'end_date.after_or_equal' => 'A Data Final deve ser igual ou posterior à Data Inicial.',
        ], (new InformativeStoreRequest())->messages());
    }

    private static function dadosValidos(): array
    {
        return [
            'level'               => 'P',
            'title'               => 'Manutenção programada',
            'text'                => 'O sistema ficará indisponível.',
            'status'              => '1',
            'informative_type_id' => 1,
            'flex_table_id'       => 2,
            'product_id'          => 3,
            'client_company_id'   => 4,
            'start_date'          => '2026-07-01',
            'end_date'            => '2026-07-31',
            'periodicity_days'    => 7,
        ];
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new InformativeStoreRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
