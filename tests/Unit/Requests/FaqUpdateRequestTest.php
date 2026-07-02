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
    public function test_estende_o_store_request(): void
    {
        $this->assertInstanceOf(FaqStoreRequest::class, new FaqUpdateRequest());
    }

    public function test_herda_regras_mensagens_e_atributos_do_store(): void
    {
        $store  = new FaqStoreRequest();
        $update = new FaqUpdateRequest();

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
        $this->assertSame($store->attributes(), $update->attributes());
    }

    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new FaqUpdateRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new FaqUpdateRequest())->authorize());
    }

    public function test_dados_validos_passam(): void
    {
        $request = new FaqUpdateRequest();

        $validator = Validator::make([
            'question' => 'Como alterar a senha?',
            'status'   => '0',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_question_obrigatoria_reprova_quando_ausente(): void
    {
        $request = new FaqUpdateRequest();

        $validator = Validator::make([
            'status' => '1',
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('question', $validator->errors()->toArray());
    }
}
