<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\InformativeTypeStoreRequest;
use App\Http\Requests\InformativeTypeUpdateRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class InformativeTypeUpdateRequestTest extends TestCase
{
    public function test_extends_the_store_request(): void
    {
        $this->assertInstanceOf(InformativeTypeStoreRequest::class, new InformativeTypeUpdateRequest());
    }

    public function test_inherits_rules_messages_and_attributes_from_store(): void
    {
        $store  = new InformativeTypeStoreRequest();
        $update = new InformativeTypeUpdateRequest();

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
        $this->assertSame($store->attributes(), $update->attributes());
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new InformativeTypeUpdateRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeTypeUpdateRequest())->authorize());
    }

    public function test_valid_data_passes(): void
    {
        $request = new InformativeTypeUpdateRequest();

        $validator = Validator::make([
            'description' => 'Notice',
            'status'      => '0',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_required_description_fails_when_missing(): void
    {
        $request = new InformativeTypeUpdateRequest();

        $validator = Validator::make([
            'status' => '1',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('description', $validator->errors()->toArray());
    }
}
