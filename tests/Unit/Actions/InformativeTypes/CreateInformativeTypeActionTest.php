<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\InformativeTypes;

use App\Actions\InformativeTypes\CreateInformativeTypeAction;
use App\Models\InformativeType;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CreateInformativeTypeActionTest extends TestCase
{
    use CreatesDomainTables;

    private CreateInformativeTypeAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(CreateInformativeTypeAction::class);
    }

    public function test_handle_creates_informative_type(): void
    {
        $informativeType = $this->action->handle([
            'description' => 'General Announcement',
            'initials'    => 'GA',
            'status'      => '1',
        ]);

        $this->assertInstanceOf(InformativeType::class, $informativeType);
        $this->assertTrue($informativeType->exists);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame('General Announcement', $fresh->descricao);
        $this->assertSame('GA', $fresh->sigla);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_without_initials_leaves_initials_null(): void
    {
        $informativeType = $this->action->handle([
            'description' => 'No Initials',
            'status'      => '0',
        ]);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame('No Initials', $fresh->descricao);
        $this->assertNull($fresh->sigla);
        $this->assertSame(0, (int) $fresh->status);
    }
}
