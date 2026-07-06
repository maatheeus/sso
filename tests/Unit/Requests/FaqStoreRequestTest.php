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
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new FaqStoreRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new FaqStoreRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        $validator = $this->makeValidator(self::validData());

        $this->assertFalse($validator->fails());
    }

    public function test_only_required_fields_pass(): void
    {
        $validator = $this->makeValidator([
            'question' => 'How to issue an invoice?',
            'status'   => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function requiredFields(): array
    {
        return [
            'question' => ['question'],
            'status'   => ['status'],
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
            'question over 255'     => ['question', str_repeat('a', 256)],
            'question not string'   => ['question', 123],
            'answer not string'     => ['answer', ['x']],
            'tag over 100'          => ['tag', str_repeat('a', 101)],
            'status not boolean'    => ['status', 'ativo'],
            'status invalid number' => ['status', 2],
            'user_id not integer'   => ['user_id', 'abc'],
            'user_id less than 1'   => ['user_id', 0],
            'user_id negative'      => ['user_id', -5],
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

    public function test_custom_message_for_user_id_min(): void
    {
        $data            = self::validData();
        $data['user_id'] = 0;

        $validator = $this->makeValidator($data);

        $this->assertSame(
            'O campo Usuário deve ser um ID válido.',
            $validator->errors()->first('user_id'),
        );
    }

    public function test_error_messages_use_custom_attributes(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Pergunta', $validator->errors()->first('question'));
        $this->assertStringContainsString('Status', $validator->errors()->first('status'));
    }

    public function test_attributes_maps_all_fields(): void
    {
        $this->assertSame([
            'question' => 'Pergunta',
            'answer'   => 'Resposta',
            'tag'      => 'Tag',
            'status'   => 'Status',
            'user_id'  => 'Usuário',
        ], (new FaqStoreRequest())->attributes());
    }

    public function test_messages_defines_user_id_min_message(): void
    {
        $this->assertSame(
            ['user_id.min' => 'O campo Usuário deve ser um ID válido.'],
            (new FaqStoreRequest())->messages(),
        );
    }

    private static function validData(): array
    {
        return [
            'question' => 'How to issue an invoice?',
            'answer'   => 'Acesse o menu financeiro.',
            'tag'      => 'financeiro',
            'status'   => '1',
            'user_id'  => 10,
        ];
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new FaqStoreRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
