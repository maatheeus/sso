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
    public function test_estende_o_store_request(): void
    {
        $this->assertInstanceOf(InformativeTypeStoreRequest::class, new InformativeTypeUpdateRequest());
    }

    public function test_herda_regras_mensagens_e_atributos_do_store(): void
    {
        $store  = new InformativeTypeStoreRequest();
        $update = new InformativeTypeUpdateRequest();

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
        $this->assertSame($store->attributes(), $update->attributes());
    }

    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new InformativeTypeUpdateRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new InformativeTypeUpdateRequest())->authorize());
    }

    public function test_dados_validos_passam(): void
    {
        $request = new InformativeTypeUpdateRequest();

        $validator = Validator::make([
            'description' => 'Aviso',
            'status'      => '0',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_descricao_obrigatoria_reprova_quando_ausente(): void
    {
        $request = new InformativeTypeUpdateRequest();

        $validator = Validator::make([
            'status' => '1',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('description', $validator->errors()->toArray());
    }
}
