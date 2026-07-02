<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Enums\PermissionAction;
use App\Http\Requests\PermissionGroupUpdateRequest;
use App\Models\Module;
use App\Models\Permission;
use App\Models\UserGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class PermissionGroupController extends Controller
{
    public function index(): View
    {
        return view('permissions.index', [
            'groups' => UserGroup::withCount('permissions')->where('status', 1)->orderBy('nome')->get(),
        ]);
    }

    public function edit(UserGroup $group): View
    {
        $order = array_flip(array_column(PermissionAction::cases(), 'value'));

        $actions = Permission::distinct()
            ->pluck('acao')
            ->sortBy(fn (string $acao): int => $order[$acao] ?? 99)
            ->values();

        return view('permissions.edit', [
            'group'    => $group,
            'modules'  => Module::with(['screens.permissions'])->orderBy('ordem')->get(),
            'actions'  => $actions,
            'assigned' => $group->permissions()->pluck('acl_permissoes.id')->all(),
        ]);
    }

    public function update(PermissionGroupUpdateRequest $request, UserGroup $group): RedirectResponse
    {
        $group->permissions()->sync($request->validated('permissions', []));
        UserGroup::flushPermissionCache($group->id);

        return to_route('permissions.index')->success(__('messages.permissions.updated'));
    }
}
