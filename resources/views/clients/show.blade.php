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
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-8 border border-[#CAC4D0] w-full">
        <div class="flex items-center justify-between gap-4 border-b border-[#E7E0EC] pb-5">
            <div class="flex items-center gap-4">
                <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                    <i class="fa-solid fa-building text-lg"></i>
                </span>
                <div>
                    <h1 class="text-xl font-semibold text-[#1D1B20]">{{ $client->nome_fantasia ?? $client->nome }}</h1>
                    <p class="mt-1 text-sm text-[#79747E]">Confira as informações cadastradas.</p>
                </div>
            </div>
            <a href="{{ route('clients.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Voltar</a>
        </div>

        <dl class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">CNPJ</dt>
                <dd class="mt-1 text-sm font-mono text-[#1D1B20]">{{ $client->cnpj ?: '-' }}</dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Status</dt>
                <dd class="mt-2">
                    @if($client->status)
                        <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700"><i class="fa-solid fa-circle text-[8px]"></i> Ativo</span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700"><i class="fa-regular fa-circle text-[8px]"></i> Inativo</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="bg-[#FFFBFE] rounded-lg shadow-sm flex items-center justify-between px-6 py-4 border border-[#CAC4D0]">
        <h2 class="text-lg font-semibold text-[#1D1B20] flex items-center gap-3">
            <span class="h-10 w-10 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-server text-base"></i>
            </span>
            Sistemas
        </h2>
        <div class="flex items-center gap-2">
            <button type="button" id="bulk-status-btn" class="inline-flex h-10 items-center gap-2 rounded-full border border-[#CAC4D0] px-5 text-sm font-semibold text-[#6750A4] shadow-sm transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#EADDFF]">
                <i class="fa-solid fa-boxes-stacked"></i> Gerenciar Sistemas
            </button>
            <a href="{{ route('clients.systems.create', $client) }}" class="inline-flex h-10 items-center gap-2 rounded-full bg-[#273F5B] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
                <i class="fa-solid fa-plus"></i> Adicionar Sistema
            </a>
        </div>
    </div>
    <form id="bulk-status-form" action="{{ route('clients.systems.bulkToggleStatus', $client) }}" method="POST" class="hidden">
        @csrf
    </form>
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-0 overflow-x-auto border border-[#CAC4D0]">
        <table class="min-w-full divide-y divide-[#E7E0EC] text-sm">
            <thead class="bg-[#F7F2FA]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">ID</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Descrição</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Produto</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Driver</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-[#49454F]">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E7E0EC]">
                @forelse($client->systems as $system)
                <tr class="text-[#1D1B20] transition hover:bg-[#F7F2FA]">
                    <td class="px-4 py-3">{{ $system->id }}</td>
                    <td class="px-4 py-3 font-medium">{{ $system->descricao ?? $system->nome_banco }}</td>
                    <td class="px-4 py-3">{{ $system->product?->nome ?? '-' }}</td>
                    <td class="px-4 py-3">
                        @if($system->driver_db)
                            <span class="inline-flex items-center rounded-full bg-[#EADDFF] px-3 py-1 text-xs font-medium text-[#273F5B]">{{ $system->driver_db }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if($system->status)
                            <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700"><i class="fa-solid fa-circle text-[8px]"></i> Ativo</span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700"><i class="fa-regular fa-circle text-[8px]"></i> Inativo</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ route('clients.systems.show', [$client, $system]) }}" title="Visualizar" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#273F5B] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-eye"></i></a>
                            <a href="{{ route('clients.systems.edit', [$client, $system]) }}" title="Editar" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#6750A4] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-pen-to-square"></i></a>
                            <form action="{{ route('clients.systems.toggleStatus', [$client, $system]) }}" method="POST" class="inline-block toggle-status-form" data-prazo-ativacao="{{ $system->prazo_ativacao }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="activation_deadline" class="activation-deadline-input">
                                <button type="button" title="{{ $system->status ? 'Inativar' : 'Ativar' }}" class="inline-flex h-8 w-8 items-center justify-center rounded-full {{ $system->status ? 'text-orange-600 hover:bg-orange-50' : 'text-green-700 hover:bg-green-50' }} transition">
                                    <i class="fa-solid {{ $system->status ? 'fa-toggle-off' : 'fa-toggle-on' }}"></i>
                                </button>
                            </form>
                            <form action="{{ route('clients.systems.destroy', [$client, $system]) }}" method="POST" class="inline-block delete-system-form">
                                @csrf
                                @method('DELETE')
                                <button type="button" title="Remover" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-700 transition hover:bg-red-50">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-8 text-center text-[#79747E]">Nenhum sistema cadastrado para este cliente.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('clients.partials.bulk-status-modal')
@include('clients.partials.system-toggle-status')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var systems = @json($systems);

    document.getElementById('bulk-status-btn')?.addEventListener('click', function () {
        openBulkSystemsStatusModal(systems, function (ids, deadline) {
            var form = document.getElementById('bulk-status-form');
            form.querySelectorAll('input[name="system_ids[]"], input[name="activation_deadline"]').forEach(function (input) {
                input.remove();
            });
            ids.forEach(function (id) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'system_ids[]';
                input.value = id;
                form.appendChild(input);
            });
            if (deadline) {
                var deadlineInput = document.createElement('input');
                deadlineInput.type = 'hidden';
                deadlineInput.name = 'activation_deadline';
                deadlineInput.value = deadline;
                form.appendChild(deadlineInput);
            }
            form.submit();
        });
    });

    document.querySelectorAll('.delete-system-form').forEach(function(form) {
        form.querySelector('button[type="button"]').addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Confirmar exclusão',
                text: 'Tem certeza que deseja excluir este sistema? Esta ação não poderá ser desfeita.',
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

    bindSystemToggleForms();
});
</script>
@endpush
