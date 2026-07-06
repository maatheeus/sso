<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\InformativeTypes;

use App\Actions\InformativeTypes\UpdateInformativeTypeAction;
use App\Models\InformativeType;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class UpdateInformativeTypeActionTest extends TestCase
{
    use CreatesDomainTables;

    private UpdateInformativeTypeAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(UpdateInformativeTypeAction::class);
    }

    public function test_handle_updates_type_data(): void
    {
        $informativeType = $this->createInformativeType();

        $result = $this->action->handle($informativeType, [
            'description' => 'Updated Description',
            'initials'    => 'UD',
            'status'      => '0',
        ]);

        $this->assertSame($informativeType->id, $result->id);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame('Updated Description', $fresh->descricao);
        $this->assertSame('UD', $fresh->sigla);
        $this->assertSame(0, (int) $fresh->status);
    }

    public function test_handle_does_not_change_creation_date(): void
    {
        $informativeType = $this->createInformativeType();
        $createdOriginal = $informativeType->created;

        $this->action->handle($informativeType, [
            'description' => 'Updated Description',
            'status'      => '1',
        ]);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createInformativeType(): InformativeType
    {
        $informativeType            = new InformativeType();
        $informativeType->descricao = 'General Announcement';
        $informativeType->sigla     = 'GA';
        $informativeType->status    = 1;
        $informativeType->created   = '2020-01-01 00:00:00';

        $informativeType->save();

        return $informativeType;
    }
}
