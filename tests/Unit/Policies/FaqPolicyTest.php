<?php

declare(strict_types = 1);

namespace Tests\Unit\Policies;

use App\Models\Faq;
use App\Models\User;
use App\Policies\FaqPolicy;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class FaqPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private FaqPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new FaqPolicy();
    }

    private function userWithPermission(string $slug, bool $granted): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->once()->with($slug)->andReturn($granted);

        return $user;
    }

    public function test_view_any_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->viewAny($this->userWithPermission('faqs.view', true)));
    }

    public function test_view_any_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermission('faqs.view', false)));
    }

    public function test_view_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->view($this->userWithPermission('faqs.view', true), new Faq()));
    }

    public function test_view_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->view($this->userWithPermission('faqs.view', false), new Faq()));
    }

    public function test_create_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->create($this->userWithPermission('faqs.create', true)));
    }

    public function test_create_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->create($this->userWithPermission('faqs.create', false)));
    }

    public function test_update_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->update($this->userWithPermission('faqs.update', true), new Faq()));
    }

    public function test_update_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->update($this->userWithPermission('faqs.update', false), new Faq()));
    }

    public function test_delete_permite_com_permissao(): void
    {
        $this->assertTrue($this->policy->delete($this->userWithPermission('faqs.delete', true), new Faq()));
    }

    public function test_delete_nega_sem_permissao(): void
    {
        $this->assertFalse($this->policy->delete($this->userWithPermission('faqs.delete', false), new Faq()));
    }
}
