@extends('layouts.app')

@section('content')
    @if(session('success'))
        <div class="mb-4">
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-4">
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700" role="alert">
                <span class="block sm:inline">{{ $errors->first() }}</span>
            </div>
        </div>
    @endif
<div class="flex flex-col gap-6">
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm flex items-center justify-between px-6 py-4 border border-[#CAC4D0]">
        <h1 class="text-xl font-semibold text-[#1D1B20] flex items-center gap-3">
            <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-building text-lg"></i>
            </span>
            Clientes
        </h1>
        <a href="{{ route('clients.create') }}" class="inline-flex h-10 items-center gap-2 rounded-full bg-[#273F5B] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
            <i class="fa-solid fa-plus"></i> Adicionar
        </a>
    </div>
    <form method="GET" action="" class="bg-[#FFFBFE] rounded-lg shadow-sm flex flex-wrap gap-4 p-5 items-end border border-[#CAC4D0]">
        <div class="flex flex-col flex-1 min-w-45">
            <label for="name" class="mb-1 block text-xs font-medium text-[#49454F]">Filtrar por nome ou CNPJ</label>
            <input type="text" name="name" id="name" value="{{ $name }}" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20" placeholder="Nome, nome fantasia ou CNPJ">
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="status" class="mb-1 block text-xs font-medium text-[#49454F]">Status</label>
            <select name="status" id="status" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20">
                <option value="" @if($status==="") selected @endif>Todos</option>
                <option value="ativo" @if($status==="ativo") selected @endif>Ativo</option>
                <option value="inativo" @if($status==="inativo") selected @endif>Inativo</option>
            </select>
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="order" class="mb-1 block text-xs font-medium text-[#49454F]">Ordem</label>
            <select name="order" id="order" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20">
                <option value="asc" @if($order==="asc") selected @endif>A-Z</option>
                <option value="desc" @if($order==="desc") selected @endif>Z-A</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-full bg-[#273F5B] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
                <i class="fa-solid fa-filter"></i> Filtrar
            </button>
        </div>
    </form>
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-0 overflow-x-auto border border-[#CAC4D0]">
        <table class="min-w-full divide-y divide-[#E7E0EC] text-sm">
            <thead class="bg-[#F7F2FA]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">ID</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Nome Fantasia</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">CNPJ</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-[#49454F]">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E7E0EC]">
                @forelse($clients as $client)
                <tr class="text-[#1D1B20] transition hover:bg-[#F7F2FA]">
                    <td class="px-4 py-3">
                        <button type="button" class="expand-systems-btn mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full text-[#6750A4] transition hover:bg-[#EADDFF]" data-target="systems-row-{{ $client->id }}" title="Ver sistemas">
                            <i class="fa-solid fa-chevron-right text-xs transition-transform"></i>
                        </button>
                        {{ $client->id }}
                    </td>
                    <td class="px-4 py-3 font-medium">{{ $client->nome_fantasia ?? $client->nome }}</td>
                    <td class="px-4 py-3">{{ $client->cnpj ?: '-' }}</td>
                    <td class="px-4 py-3">
                        @if($client->status)
                            <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700"><i class="fa-solid fa-circle text-[8px]"></i> Ativo</span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700"><i class="fa-regular fa-circle text-[8px]"></i> Inativo</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ route('clients.show', $client->id) }}" title="Visualizar" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#273F5B] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-eye"></i></a>
                            <a href="{{ route('clients.edit', $client->id) }}" title="Editar" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#6750A4] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-pen-to-square"></i></a>
                            <form action="{{ route('clients.toggleStatus', $client->id) }}" method="POST" class="inline-block toggle-company-status-form">
                                @csrf
                                @method('PATCH')
                                <button type="button" title="{{ $client->status ? 'Inativar Cliente' : 'Ativar Cliente' }}" class="inline-flex h-8 w-8 items-center justify-center rounded-full {{ $client->status ? 'text-orange-600 hover:bg-orange-50' : 'text-green-700 hover:bg-green-50' }} transition">
                                    <i class="fa-solid {{ $client->status ? 'fa-toggle-off' : 'fa-toggle-on' }}"></i>
                                </button>
                            </form>
                            <form action="{{ route('clients.destroy', $client->id) }}" method="POST" class="inline-block delete-client-form">
                                @csrf
                                @method('DELETE')
                                <button type="button" title="Remover" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-700 transition hover:bg-red-50">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <tr id="systems-row-{{ $client->id }}" class="hidden bg-[#F7F2FA]">
                    <td colspan="5" class="px-4 py-4">
                        <div class="rounded-lg border border-[#E7E0EC] bg-white overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#E7E0EC] text-sm">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-[#49454F]">Descrição</th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-[#49454F]">Produto</th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-[#49454F]">Driver</th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase text-[#49454F]">Status</th>
                                        <th class="px-4 py-2 text-center text-xs font-semibold uppercase text-[#49454F]">Ação</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7E0EC]">
                                    @forelse($client->systems as $system)
                                    <tr>
                                        <td class="px-4 py-2">{{ $system->descricao ?? $system->nome_banco }}</td>
                                        <td class="px-4 py-2">{{ $system->product?->nome ?? '-' }}</td>
                                        <td class="px-4 py-2">
                                            @if($system->driver_db)
                                                <span class="inline-flex items-center rounded-full bg-[#EADDFF] px-3 py-1 text-xs font-medium text-[#273F5B]">{{ $system->driver_db }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($system->status)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700"><i class="fa-solid fa-circle text-[8px]"></i> Ativo</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700"><i class="fa-regular fa-circle text-[8px]"></i> Inativo</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-center">
                                            <form action="{{ route('clients.systems.toggleStatus', [$client, $system]) }}" method="POST" class="inline-block toggle-status-form" data-prazo-ativacao="{{ $system->prazo_ativacao }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="activation_deadline" class="activation-deadline-input">
                                                <button type="button" title="{{ $system->status ? 'Inativar' : 'Ativar' }}" class="inline-flex h-8 w-8 items-center justify-center rounded-full {{ $system->status ? 'text-orange-600 hover:bg-orange-50' : 'text-green-700 hover:bg-green-50' }} transition">
                                                    <i class="fa-solid {{ $system->status ? 'fa-toggle-off' : 'fa-toggle-on' }}"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="py-4 text-center text-[#79747E]">Nenhum sistema cadastrado para este cliente.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-[#79747E]">Nenhum cliente encontrado.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mt-2 gap-2">
        <div class="text-sm font-medium text-[#49454F]">
            Mostrando {{ $clients->firstItem() }} a {{ $clients->lastItem() }} de {{ $total }} resultados
        </div>
        <div>
            {{ $clients->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('clients.partials.system-toggle-status')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.expand-systems-btn').forEach(function(button) {
        button.addEventListener('click', function () {
            var target = document.getElementById(button.dataset.target);
            var icon = button.querySelector('i');
            target.classList.toggle('hidden');
            icon.classList.toggle('rotate-90');
        });
    });

    document.querySelectorAll('.delete-client-form').forEach(function(form) {
        form.querySelector('button[type="button"]').addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Confirmar exclusão',
                text: 'Tem certeza que deseja excluir este cliente? Esta ação não poderá ser desfeita.',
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

    document.querySelectorAll('.toggle-company-status-form').forEach(function(form) {
        var button = form.querySelector('button[type="button"]');
        var activating = button.querySelector('i').classList.contains('fa-toggle-on');

        button.addEventListener('click', function () {
            Swal.fire({
                title: activating ? 'Ativar cliente?' : 'Inativar cliente?',
                text: activating ? 'O cliente voltará a ficar ativo.' : 'O cliente ficará inativo.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#273F5B',
                cancelButtonColor: '#79747E',
                confirmButtonText: activating ? 'Ativar' : 'Inativar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    bindSystemToggleForms();
});
</script>
@endpush
