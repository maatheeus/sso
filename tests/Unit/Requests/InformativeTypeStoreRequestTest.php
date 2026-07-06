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
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new InformativeTypeStoreRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeTypeStoreRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        $this->assertFalse($this->makeValidator(self::validData())->fails());
    }

    public function test_only_required_fields_pass(): void
    {
        $validator = $this->makeValidator([
            'description' => 'Comunicado geral',
            'status'      => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function requiredFields(): array
    {
        return [
            'description' => ['description'],
            'status'      => ['status'],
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
            'description above 255'    => ['description', str_repeat('a', 256)],
            'description not a string' => ['description', 123],
            'initials above 2'         => ['initials', 'ABC'],
            'status not boolean'       => ['status', 'ativo'],
            'invalid status number'    => ['status', 2],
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

    public function test_error_messages_use_custom_attributes(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Descrição', $validator->errors()->first('description'));
        $this->assertStringContainsString('Status', $validator->errors()->first('status'));
    }

    public function test_attributes_maps_all_fields(): void
    {
        $this->assertSame([
            'description' => 'Descrição',
            'initials'    => 'Sigla',
            'status'      => 'Status',
        ], (new InformativeTypeStoreRequest())->attributes());
    }

    private static function validData(): array
    {
        return [
            'description' => 'Comunicado geral',
            'initials'    => 'CG',
            'status'      => '1',
        ];
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new InformativeTypeStoreRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
