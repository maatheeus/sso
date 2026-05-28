<?php

namespace App\Http\Controllers;

use App\Data\Dto\UserDTO;
use App\Http\Requests\UserIndexRequest;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use App\Repositories\GroupInforgenesesRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private UserRepository $userRepository,
        private GroupInforgenesesRepository $groupRepository
    ) {}

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();
        return redirect()->route('users.index')->with('success', 'Usuário excluído com sucesso!');
    }

    public function index(UserIndexRequest $request): View
    {
        $filters = $request->filters();
        $users = $this->userRepository->paginateWithFilters($filters);
        $total = $users->total();

        return view('users.index', [
            'users' => $users,
            'total' => $total,
            ...$filters,
        ]);
    }

    public function create(): View
    {
        $groups = $this->groupRepository->all();

        return view('users.create', compact('groups'));
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userData = UserDTO::fromArray($validated);
        $this->userRepository->createUser($userData);

        return redirect()->route('users.index')->with('success', 'Usuário criado com sucesso!');
    }

    public function edit(User $user): View
    {
        $groups = $this->groupRepository->all();

        return view('users.edit', compact('user', 'groups'));
    }

    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $userData = UserDTO::fromArray($validated);
        $this->userRepository->updateUser($user, $userData);

        return redirect()->route('users.index')->with('success', 'Usuário atualizado com sucesso!');
    }

    public function show(User $user): View
    {
        return view('users.show', compact('user'));
    }
}
