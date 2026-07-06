<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests\Concerns;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Tests\TestCase;

class SanitizesInputTest extends TestCase
{
    public function test_sanitize_value_removes_html_tags_and_whitespace(): void
    {
        $this->assertSame('alert(1)Fulano', $this->request()->exposeSanitizeValue('  <script>alert(1)</script>Fulano  '));
    }

    public function test_sanitize_value_preserves_non_string_values(): void
    {
        $request = $this->request();

        $this->assertSame(123, $request->exposeSanitizeValue(123));
        $this->assertNull($request->exposeSanitizeValue(null));
        $this->assertTrue($request->exposeSanitizeValue(true));
    }

    public function test_sanitize_array_ignores_fields_in_exception_list(): void
    {
        $validated = $this->request()->exposeSanitizeArray([
            'name'     => '  <b>Fulano</b>  ',
            'password' => '  segredo  ',
        ]);

        $this->assertSame('Fulano', $validated['name']);
        $this->assertSame('  segredo  ', $validated['password']);
    }

    private function request(): FormRequest
    {
        return new class () extends FormRequest {
            use SanitizesInput;

            public function exposeSanitizeValue(mixed $value): mixed
            {
                return $this->sanitizeValue($value);
            }

            public function exposeSanitizeArray(array $data): array
            {
                return $this->sanitizeArray($data);
            }
        };
    }
}
