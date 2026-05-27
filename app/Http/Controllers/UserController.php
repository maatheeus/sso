<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserIndexRequest;
use App\Repositories\UserRepository;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserRepository $userRepository) {}

    public function index(UserIndexRequest $request): View
    {
        $filters = $request->filters();
        $users   = $this->userRepository->paginateWithFilters($filters);
        $total   = $users->total();

        return view('users.index', [
            'users' => $users,
            'total' => $total,
            ...$filters,
        ]);
    }
}
