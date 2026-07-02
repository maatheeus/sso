<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Users\CreateUserAction;
use App\Actions\Users\UpdateUserAction;
use App\Http\Requests\UserIndexRequest;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use App\Repositories\UserGroupRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserGroupRepository $groupRepository,
    ) {
        $this->authorizeResource(User::class);
    }

    public function index(UserIndexRequest $request): View
    {
        $filters = $request->filters();
        $users   = $this->userRepository->paginateWithFilters($filters);

        return view('users.index', [
            'users' => $users,
            'total' => $users->total(),
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('users.create', ['groups' => $this->groupRepository->all()]);
    }

    public function store(UserStoreRequest $request, CreateUserAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('users.index')->success(__('messages.users.created'));
    }

    public function show(User $user): View
    {
        return view('users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user'   => $user,
            'groups' => $this->groupRepository->all(),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user, UpdateUserAction $action): RedirectResponse
    {
        $action->handle($user, $request->validated());

        return to_route('users.index')->success(__('messages.users.updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return to_route('users.index')->success(__('messages.users.deleted'));
    }
}
