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
    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new FaqIndexRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new FaqIndexRequest())->authorize());
    }

    public function test_empty_data_passes(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_valid_data_passes(): void
    {
        $validator = $this->makeValidator([
            'question' => 'How to issue an invoice?',
            'tag'      => 'financeiro',
            'status'   => 'inativo',
            'orderBy'  => 'pergunta',
            'order'    => 'asc',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function invalidData(): array
    {
        return [
            'question over 255'   => [['question' => str_repeat('a', 256)], 'question'],
            'question not string' => [['question' => 123], 'question'],
            'tag over 100'        => [['tag' => str_repeat('a', 101)], 'tag'],
            'status invalid'      => [['status' => 'pendente'], 'status'],
            'orderBy invalid'     => [['orderBy' => 'id'], 'orderBy'],
            'order invalid'       => [['order' => 'aleatorio'], 'order'],
        ];
    }

    #[DataProvider('invalidData')]
    public function test_invalid_data_fails(array $data, string $field): void
    {
        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_filters_returns_defaults_when_no_input(): void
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

    public function test_filters_returns_provided_values(): void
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

    public function test_filters_sanitizes_html_tags_and_whitespace(): void
    {
        $request = FaqIndexRequest::create('/faqs', 'GET', [
            'question' => '  <b>How to issue an invoice?</b>  ',
            'tag'      => '  <i>financeiro</i>  ',
        ]);

        $filters = $request->filters();

        $this->assertSame('How to issue an invoice?', $filters['question']);
        $this->assertSame('financeiro', $filters['tag']);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new FaqIndexRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
