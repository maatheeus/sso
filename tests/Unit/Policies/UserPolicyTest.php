<?php

declare(strict_types = 1);

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\UserPolicy;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class UserPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private UserPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new UserPolicy();
    }

    private function userWithPermission(string $slug, bool $granted, ?int $id = null): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->with($slug)->andReturn($granted);

        if ($id !== null) {
            $user->id = $id;
        }

        return $user;
    }

    private function targetUser(int $id): User
    {
        $model     = new User();
        $model->id = $id;

        return $model;
    }

    public function test_view_any_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->viewAny($this->userWithPermission('users.view', true)));
    }

    public function test_view_any_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermission('users.view', false)));
    }

    public function test_view_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->view($this->userWithPermission('users.view', true), new User()));
    }

    public function test_view_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->view($this->userWithPermission('users.view', false), new User()));
    }

    public function test_create_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->create($this->userWithPermission('users.create', true)));
    }

    public function test_create_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->create($this->userWithPermission('users.create', false)));
    }

    public function test_update_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->update($this->userWithPermission('users.update', true), new User()));
    }

    public function test_update_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->update($this->userWithPermission('users.update', false), new User()));
    }

    public function test_delete_permite_com_permissao_e_usuario_diferente(): void
    {
        $user = $this->userWithPermission('users.delete', true, 1);

        $this->assertTrue($this->policy->delete($user, $this->targetUser(2)));
    }

    public function test_delete_nega_sem_permissao(): void
    {
        $user = $this->userWithPermission('users.delete', false, 1);

        $this->assertFalse($this->policy->delete($user, $this->targetUser(2)));
    }

    public function test_delete_nega_auto_exclusao_mesmo_com_permissao(): void
    {
        $user = $this->userWithPermission('users.delete', true, 1);

        $this->assertFalse($this->policy->delete($user, $this->targetUser(1)));
    }

    public function test_delete_nega_auto_exclusao_sem_permissao(): void
    {
        $user = $this->userWithPermission('users.delete', false, 1);

        $this->assertFalse($this->policy->delete($user, $this->targetUser(1)));
    }
}
