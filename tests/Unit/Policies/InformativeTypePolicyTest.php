<?php

declare(strict_types = 1);

namespace Tests\Unit\Policies;

use App\Models\InformativeType;
use App\Models\User;
use App\Policies\InformativeTypePolicy;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class InformativeTypePolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private InformativeTypePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new InformativeTypePolicy();
    }

    private function userWithPermission(string $slug, bool $granted): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->once()->with($slug)->andReturn($granted);

        return $user;
    }

    public function test_view_any_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->viewAny($this->userWithPermission('informative-types.view', true)));
    }

    public function test_view_any_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermission('informative-types.view', false)));
    }

    public function test_view_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->view($this->userWithPermission('informative-types.view', true), new InformativeType()));
    }

    public function test_view_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->view($this->userWithPermission('informative-types.view', false), new InformativeType()));
    }

    public function test_create_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->create($this->userWithPermission('informative-types.create', true)));
    }

    public function test_create_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->create($this->userWithPermission('informative-types.create', false)));
    }

    public function test_update_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->update($this->userWithPermission('informative-types.update', true), new InformativeType()));
    }

    public function test_update_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->update($this->userWithPermission('informative-types.update', false), new InformativeType()));
    }

    public function test_delete_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->delete($this->userWithPermission('informative-types.delete', true), new InformativeType()));
    }

    public function test_delete_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->delete($this->userWithPermission('informative-types.delete', false), new InformativeType()));
    }
}
