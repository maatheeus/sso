<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\ClientSystemToggleStatusRequest;
use App\Models\ClientSystem;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ClientSystemToggleStatusRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-14');
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new ClientSystemToggleStatusRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientSystemToggleStatusRequest())->authorize());
    }

    public function test_activation_deadline_is_required_when_activating(): void
    {
        $request = $this->makeRequestForSystem(new ClientSystem(['status' => 0]));

        $validator = Validator::make([], $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('activation_deadline', $validator->errors()->toArray());
    }

    public function test_activation_deadline_is_optional_when_deactivating(): void
    {
        $request = $this->makeRequestForSystem(new ClientSystem(['status' => 1]));

        $validator = Validator::make([], $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_activation_deadline_rejects_past_date(): void
    {
        $request = $this->makeRequestForSystem(new ClientSystem(['status' => 0]));

        $validator = Validator::make(['activation_deadline' => '2020-01-01'], $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('activation_deadline', $validator->errors()->toArray());
    }

    public function test_activation_deadline_accepts_today(): void
    {
        $request = $this->makeRequestForSystem(new ClientSystem(['status' => 0]));

        $validator = Validator::make(['activation_deadline' => '2026-07-14'], $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_activation_deadline_accepts_future_date(): void
    {
        $request = $this->makeRequestForSystem(new ClientSystem(['status' => 0]));

        $validator = Validator::make(['activation_deadline' => '2026-12-31'], $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails());
    }

    private function makeRequestForSystem(ClientSystem $system): ClientSystemToggleStatusRequest
    {
        $request = ClientSystemToggleStatusRequest::create('/clients/1/systems/1/status', 'PATCH');

        $route = new Route('PATCH', '/clients/{client}/systems/{system}/status', []);
        $route->bind($request);
        $route->setParameter('system', $system);

        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
