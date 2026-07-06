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
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new InformativeStoreRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeStoreRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        $this->assertFalse($this->makeValidator(self::validData())->fails());
    }

    public function test_only_required_fields_pass(): void
    {
        $validator = $this->makeValidator([
            'level'               => 'M',
            'title'               => 'Notice',
            'status'              => '0',
            'informative_type_id' => 0,
            'flex_table_id'       => 0,
            'product_id'          => 0,
            'client_company_id'   => 0,
        ]);

        $this->assertFalse($validator->fails());
    }

    public function test_end_date_equal_to_start_date_passes(): void
    {
        $data               = self::validData();
        $data['start_date'] = '2026-07-01';
        $data['end_date']   = '2026-07-01';

        $this->assertFalse($this->makeValidator($data)->fails());
    }

    public static function requiredFields(): array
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

    #[DataProvider('requiredFields')]
    public function test_missing_required_field_fails(string $field): void
    {
        $data = self::validData();
        unset($data[$field]);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public static function invalidValues(): array
    {
        return [
            'level not in list'                  => ['level', 'X'],
            'title above 255'                    => ['title', str_repeat('a', 256)],
            'title not a string'                 => ['title', 123],
            'text not a string'                  => ['text', ['x']],
            'status not boolean'                 => ['status', 'ativo'],
            'informative_type_id not an integer' => ['informative_type_id', 'abc'],
            'informative_type_id negative'       => ['informative_type_id', -1],
            'flex_table_id not an integer'       => ['flex_table_id', 'abc'],
            'flex_table_id negative'             => ['flex_table_id', -1],
            'product_id not an integer'          => ['product_id', 'abc'],
            'product_id negative'                => ['product_id', -1],
            'client_company_id not an integer'   => ['client_company_id', 'abc'],
            'client_company_id negative'         => ['client_company_id', -1],
            'start_date invalid'                 => ['start_date', 'nao-e-data'],
            'end_date invalid'                   => ['end_date', 'nao-e-data'],
            'periodicity_days not an integer'    => ['periodicity_days', 'abc'],
            'periodicity_days negative'          => ['periodicity_days', -1],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_value_fails(string $field, mixed $value): void
    {
        $data         = self::validData();
        $data[$field] = $value;

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_end_date_before_start_date_fails_with_custom_message(): void
    {
        $data               = self::validData();
        $data['start_date'] = '2026-07-10';
        $data['end_date']   = '2026-07-01';

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'A Data Final deve ser igual ou posterior à Data Inicial.',
            $validator->errors()->first('end_date'),
        );
    }

    public function test_invalid_level_fails_with_custom_message(): void
    {
        $data          = self::validData();
        $data['level'] = 'Z';

        $validator = $this->makeValidator($data);

        $this->assertSame(
            'O campo Nível deve ser Principal, Menu ou Login.',
            $validator->errors()->first('level'),
        );
    }

    public function test_error_messages_use_custom_attributes(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Título', $validator->errors()->first('title'));
        $this->assertStringContainsString('Tipo do Informativo', $validator->errors()->first('informative_type_id'));
    }

    public function test_attributes_maps_all_fields(): void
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

    public function test_messages_defines_custom_messages(): void
    {
        $this->assertSame([
            'level.in'                => 'O campo Nível deve ser Principal, Menu ou Login.',
            'end_date.after_or_equal' => 'A Data Final deve ser igual ou posterior à Data Inicial.',
        ], (new InformativeStoreRequest())->messages());
    }

    private static function validData(): array
    {
        return [
            'level'               => 'P',
            'title'               => 'Scheduled maintenance',
            'text'                => 'The system will be unavailable.',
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

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new InformativeStoreRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
