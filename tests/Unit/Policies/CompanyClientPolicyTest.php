<?php

declare(strict_types = 1);

namespace Tests\Unit\Policies;

use App\Models\CompanyClient;
use App\Models\User;
use App\Policies\CompanyClientPolicy;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class CompanyClientPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private CompanyClientPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new CompanyClientPolicy();
    }

    private function userWithPermission(string $slug, bool $granted): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->once()->with($slug)->andReturn($granted);

        return $user;
    }

    public function test_view_any_allows_with_permission(): void
    {
        $this->assertTrue($this->policy->viewAny($this->userWithPermission('clients.view', true)));
    }

    public function test_view_any_denies_without_permission(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermission('clients.view', false)));
    }

    public function test_view_allows_with_permission(): void
    {
        $this->assertTrue($this->policy->view($this->userWithPermission('clients.view', true), new CompanyClient()));
    }

    public function test_view_denies_without_permission(): void
    {
        $this->assertFalse($this->policy->view($this->userWithPermission('clients.view', false), new CompanyClient()));
    }

    public function test_create_allows_with_permission(): void
    {
        $this->assertTrue($this->policy->create($this->userWithPermission('clients.create', true)));
    }

    public function test_create_denies_without_permission(): void
    {
        $this->assertFalse($this->policy->create($this->userWithPermission('clients.create', false)));
    }

    public function test_update_allows_with_permission(): void
    {
        $this->assertTrue($this->policy->update($this->userWithPermission('clients.update', true), new CompanyClient()));
    }

    public function test_update_denies_without_permission(): void
    {
        $this->assertFalse($this->policy->update($this->userWithPermission('clients.update', false), new CompanyClient()));
    }

    public function test_delete_allows_with_permission(): void
    {
        $this->assertTrue($this->policy->delete($this->userWithPermission('clients.delete', true), new CompanyClient()));
    }

    public function test_delete_denies_without_permission(): void
    {
        $this->assertFalse($this->policy->delete($this->userWithPermission('clients.delete', false), new CompanyClient()));
    }
}
