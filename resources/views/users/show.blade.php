@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-6">
    @include('components.breadcrumb', [
        'items' => [
            ['label' => 'Usuários', 'url' => route('users.index'), 'icon' => 'fa-solid fa-users'],
            ['label' => 'Visualizar Usuário', 'url' => '', 'icon' => 'fa-solid fa-user'],
        ]
    ])
    <div class="bg-white rounded-lg shadow flex items-center px-6 py-4 border border-gray-200">
        <h1 class="text-xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-user"></i> Visualizar Usuário
        </h1>
        <a href="{{ route('users.index') }}" class="ml-auto px-4 py-2 rounded bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold">Voltar</a>
    </div>
    <div class="bg-white rounded-lg shadow p-8 border border-gray-200 w-full">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
            <div>
                <dt class="font-semibold text-gray-700">Nome</dt>
                <dd class="text-gray-900">{{ $user->nome }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">Login</dt>
                <dd class="text-gray-900">{{ $user->login }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">E-mail</dt>
                <dd class="text-gray-900">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">Celular</dt>
                <dd class="text-gray-900">{{ $user->celular }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">Grupo</dt>
                <dd class="text-gray-900">{{ $user->group?->nome_fantasia ?? '-' }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">Acessar Sistemas?</dt>
                <dd class="text-gray-900">{{ $user->acessarSistemas ? 'Sim' : 'Não' }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">Status</dt>
                <dd class="text-gray-900">
                    @if($user->status)
                        <span class="inline-flex items-center gap-1 text-green-700 bg-green-100 rounded px-2 py-0.5 text-xs"><i class="fa-solid fa-circle"></i> Ativo</span>
                    @else
                        <span class="inline-flex items-center gap-1 text-red-700 bg-red-100 rounded px-2 py-0.5 text-xs"><i class="fa-regular fa-circle"></i> Inativo</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-gray-700">Criado em</dt>
                <dd class="text-gray-900">{{ $user->created ? \Carbon\Carbon::parse($user->created)->format('d/m/Y H:i') : '-' }}</dd>
            </div>
        </dl>
    </div>
</div>
@endsection
