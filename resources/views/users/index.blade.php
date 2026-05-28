@extends('layouts.app')

@section('content')
    @if(session('success'))
        <div class="mb-4">
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        </div>
    @endif
    @include('components.breadcrumb', [
        'items' => [
            ['label' => 'Usuários', 'url' => route('users.index'), 'icon' => 'fa-solid fa-users'],
        ]
    ])
<div class="flex flex-col gap-6">
    <div class="bg-white rounded-lg shadow flex items-center justify-between px-6 py-4 mb-2 border border-gray-200">
        <h1 class="text-xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-users"></i> Usuários
        </h1>
        <a href="{{ route('users.create') }}" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm font-semibold shadow transition">
            <i class="fa-solid fa-plus"></i> Adicionar
        </a>
    </div>
    <form method="GET" action="" class="bg-white rounded-lg shadow flex flex-wrap gap-4 p-4 items-end border border-gray-200">
        <div class="flex flex-col flex-1 min-w-45">
            <label for="name" class="block text-xs font-medium text-gray-600 mb-1">Filtrar por nome</label>
            <input type="text" name="name" id="name" value="{{ $name }}" class="border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-gray-300 focus:border-gray-400 w-full" placeholder="Nome do usuário">
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="status" class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select name="status" id="status" class="border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-gray-300 focus:border-gray-400 w-full">
                <option value="" @if($status==="") selected @endif>Todos</option>
                <option value="ativo" @if($status==="ativo") selected @endif>Ativo</option>
                <option value="inativo" @if($status==="inativo") selected @endif>Inativo</option>
            </select>
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="orderBy" class="block text-xs font-medium text-gray-600 mb-1">Ordenar por</label>
            <select name="orderBy" id="orderBy" class="border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-gray-300 focus:border-gray-400 w-full">
                 <option value="created" @if($orderBy==="created") selected @endif>Mais recente</option>
                <option value="nome" @if($orderBy==="nome") selected @endif>Nome</option>
            </select>
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="order" class="block text-xs font-medium text-gray-600 mb-1">Ordem</label>
            <select name="order" id="order" class="border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-gray-300 focus:border-gray-400 w-full">
                <option value="desc" @if($order==="desc") selected @endif>Decrescente</option>
                <option value="asc" @if($order==="asc") selected @endif>Crescente</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded text-sm flex items-center gap-2 shadow">
                <i class="fa-solid fa-filter"></i> Filtrar
            </button>
        </div>
    </form>
    <div class="bg-white rounded-lg shadow p-0 overflow-x-auto border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700 uppercase">ID</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700 uppercase">Nome</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700 uppercase">Email</th>
                     <th class="px-4 py-3 text-left font-semibold text-gray-700 uppercase">Status</th>
                     <th class="px-4 py-3 text-left font-semibold text-gray-700 uppercase">Grupo</th>
                     <th class="px-4 py-3 text-center font-semibold text-gray-700 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2">{{ $user->id }}</td>
                    <td class="px-4 py-2">{{ $user->nome }}</td>
                    <td class="px-4 py-2">{{ $user->email }}</td>
                    <td class="px-4 py-2">
                        @if(isset($user->status) ? $user->status : true)
                            <span class="inline-flex items-center gap-1 text-green-700 bg-green-100 rounded px-2 py-0.5 text-xs"><i class="fa-solid fa-circle"></i> Ativo</span>
                        @else
                            <span class="inline-flex items-center gap-1 text-red-700 bg-red-100 rounded px-2 py-0.5 text-xs"><i class="fa-regular fa-circle"></i> Inativo</span>
                        @endif
                    </td>
                    <td class="px-4 py-2">{{ $user->group?->nome_fantasia ?? '-' }}</td>
                    <td class="px-4 py-2 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ route('users.show', $user->id) }}" title="Visualizar" class="text-blue-600 hover:text-blue-800 p-1 rounded hover:bg-blue-50 transition"><i class="fa-solid fa-eye"></i></a>
                            <a href="{{ route('users.edit', $user->id) }}" title="Editar" class="text-yellow-600 hover:text-yellow-800 p-1 rounded hover:bg-yellow-50 transition"><i class="fa-solid fa-pen-to-square"></i></a>
                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="inline-block delete-user-form">
                                @csrf
                                @method('DELETE')
                                <button type="button" title="Remover" class="text-red-600 hover:text-red-800 p-1 rounded hover:bg-red-50 transition">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-gray-400 py-6">Nenhum usuário encontrado.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mt-2 gap-2">
        <div class="text-sm text-gray-600 font-medium">
            Mostrando {{ $users->firstItem() }} a {{ $users->lastItem() }} de {{ $total }} resultados
        </div>
        <div>
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.delete-user-form').forEach(function(form) {
        form.querySelector('button[type="button"]').addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Confirmar exclusão',
                text: 'Tem certeza que deseja excluir este usuário? Esta ação não poderá ser desfeita.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Excluir',
                cancelButtonText: 'Cancelar',
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
});
</script>
@endpush
