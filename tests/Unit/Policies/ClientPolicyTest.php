<?php

declare(strict_types = 1);

namespace Tests\Unit\Policies;

use App\Models\Client;
use App\Models\User;
use App\Policies\ClientPolicy;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class ClientPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private ClientPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new ClientPolicy();
    }

    private function userWithPermission(string $slug, bool $granted): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->once()->with($slug)->andReturn($granted);

        return $user;
    }

    public function test_view_any_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->viewAny($this->userWithPermission('clients.view', true)));
    }

    public function test_view_any_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermission('clients.view', false)));
    }

    public function test_view_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->view($this->userWithPermission('clients.view', true), new Client()));
    }

    public function test_view_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->view($this->userWithPermission('clients.view', false), new Client()));
    }

    public function test_create_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->create($this->userWithPermission('clients.create', true)));
    }

    public function test_create_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->create($this->userWithPermission('clients.create', false)));
    }

    public function test_update_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->update($this->userWithPermission('clients.update', true), new Client()));
    }

    public function test_update_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->update($this->userWithPermission('clients.update', false), new Client()));
    }

    public function test_delete_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->delete($this->userWithPermission('clients.delete', true), new Client()));
    }

    public function test_delete_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->delete($this->userWithPermission('clients.delete', false), new Client()));
    }
}
