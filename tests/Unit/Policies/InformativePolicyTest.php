<?php

declare(strict_types = 1);

namespace Tests\Unit\Policies;

use App\Models\Informative;
use App\Models\User;
use App\Policies\InformativePolicy;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class InformativePolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private InformativePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new InformativePolicy();
    }

    private function userWithPermission(string $slug, bool $granted): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->once()->with($slug)->andReturn($granted);

        return $user;
    }

    public function test_view_any_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->viewAny($this->userWithPermission('informatives.view', true)));
    }

    public function test_view_any_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermission('informatives.view', false)));
    }

    public function test_view_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->view($this->userWithPermission('informatives.view', true), new Informative()));
    }

    public function test_view_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->view($this->userWithPermission('informatives.view', false), new Informative()));
    }

    public function test_create_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->create($this->userWithPermission('informatives.create', true)));
    }

    public function test_create_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->create($this->userWithPermission('informatives.create', false)));
    }

    public function test_update_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->update($this->userWithPermission('informatives.update', true), new Informative()));
    }

    public function test_update_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->update($this->userWithPermission('informatives.update', false), new Informative()));
    }

    public function test_delete_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->delete($this->userWithPermission('informatives.delete', true), new Informative()));
    }

    public function test_delete_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->delete($this->userWithPermission('informatives.delete', false), new Informative()));
    }
}
