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
    public function test_estende_o_store_request(): void
    {
        $this->assertInstanceOf(InformativeStoreRequest::class, new InformativeUpdateRequest());
    }

    public function test_herda_regras_mensagens_e_atributos_do_store(): void
    {
        $store  = new InformativeStoreRequest();
        $update = new InformativeUpdateRequest();

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
        $this->assertSame($store->attributes(), $update->attributes());
    }

    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new InformativeUpdateRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeUpdateRequest())->authorize());
    }

    public function test_dados_validos_passam(): void
    {
        $request = new InformativeUpdateRequest();

        $validator = Validator::make([
            'level'               => 'L',
            'title'               => 'Aviso de login',
            'status'              => '1',
            'informative_type_id' => 1,
            'flex_table_id'       => 1,
            'product_id'          => 1,
            'client_company_id'   => 1,
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_titulo_obrigatorio_reprova_quando_ausente(): void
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
