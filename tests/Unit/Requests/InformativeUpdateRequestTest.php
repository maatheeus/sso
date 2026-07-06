<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\InformativeStoreRequest;
use App\Http\Requests\InformativeUpdateRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class InformativeUpdateRequestTest extends TestCase
{
    public function test_extends_the_store_request(): void
    {
        $this->assertInstanceOf(InformativeStoreRequest::class, new InformativeUpdateRequest());
    }

    public function test_inherits_rules_messages_and_attributes_from_store(): void
    {
        $store  = new InformativeStoreRequest();
        $update = new InformativeUpdateRequest();

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
        $this->assertSame($store->attributes(), $update->attributes());
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new InformativeUpdateRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeUpdateRequest())->authorize());
    }

    public function test_valid_data_passes(): void
    {
        $request = new InformativeUpdateRequest();

        $validator = Validator::make([
            'level'               => 'L',
            'title'               => 'Login notice',
            'status'              => '1',
            'informative_type_id' => 1,
            'flex_table_id'       => 1,
            'product_id'          => 1,
            'client_company_id'   => 1,
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_required_title_fails_when_missing(): void
    {
        $request = new InformativeUpdateRequest();

        $validator = Validator::make([
            'level'               => 'P',
            'status'              => '1',
            'informative_type_id' => 1,
            'flex_table_id'       => 1,
            'product_id'          => 1,
            'client_company_id'   => 1,
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('title', $validator->errors()->toArray());
    }
}
