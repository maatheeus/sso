<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\FaqStoreRequest;
use App\Http\Requests\FaqUpdateRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FaqUpdateRequestTest extends TestCase
{
    public function test_extends_the_store_request(): void
    {
        $this->assertInstanceOf(FaqStoreRequest::class, new FaqUpdateRequest());
    }

    public function test_inherits_rules_messages_and_attributes_from_store(): void
    {
        $store  = new FaqStoreRequest();
        $update = new FaqUpdateRequest();

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
        $this->assertSame($store->attributes(), $update->attributes());
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new FaqUpdateRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new FaqUpdateRequest())->authorize());
    }

    public function test_valid_data_passes(): void
    {
        $request = new FaqUpdateRequest();

        $validator = Validator::make([
            'question' => 'Como alterar a senha?',
            'status'   => '0',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_question_required_fails_when_missing(): void
    {
        $request = new FaqUpdateRequest();

        $validator = Validator::make([
            'status' => '1',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('question', $validator->errors()->toArray());
    }
}
