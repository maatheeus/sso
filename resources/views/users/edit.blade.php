@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-6">
    @include('components.breadcrumb', [
        'items' => [
            ['label' => 'Usuários', 'url' => route('users.index'), 'icon' => 'fa-solid fa-users'],
            ['label' => 'Editar Usuário', 'url' => '', 'icon' => 'fa-solid fa-user-pen'],
        ]
    ])
    <div class="bg-white rounded-lg shadow flex items-center px-6 py-4 border border-gray-200">
        <h1 class="text-xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-user-pen"></i> Editar Usuário
        </h1>
    </div>
    <div class="bg-white rounded-lg shadow p-8 border border-gray-200 w-full">
        @if ($errors->any())
            <div class="mb-4 text-red-600">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @include('users.form')
    </div>
</div>
@endsection
