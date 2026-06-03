@extends('layouts.app')

@section('content')
    @if(session('success'))
        <div class="mb-4">
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        </div>
    @endif
<div class="mx-auto flex w-full max-w-[1500px] flex-col gap-6">
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm flex items-center justify-between px-6 py-4 border border-[#CAC4D0]">
        <h1 class="text-xl font-semibold text-[#1D1B20] flex items-center gap-3">
            <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-newspaper text-lg"></i>
            </span>
            Informativos
        </h1>
        <a href="{{ route('informatives.create') }}" class="inline-flex h-10 items-center gap-2 rounded-full bg-[#273F5B] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
            <i class="fa-solid fa-plus"></i> Adicionar
        </a>
    </div>
    <form method="GET" action="" class="bg-[#FFFBFE] rounded-lg shadow-sm flex flex-wrap gap-4 p-5 items-end border border-[#CAC4D0]">
        <div class="flex flex-col flex-1 min-w-45">
            <label for="title" class="mb-1 block text-xs font-medium text-[#49454F]">Filtrar por título</label>
            <input type="text" name="title" id="title" value="{{ $title }}" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20" placeholder="Título do informativo">
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="level" class="mb-1 block text-xs font-medium text-[#49454F]">Nível</label>
            <select name="level" id="level" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20">
                <option value="" @if($level==="") selected @endif>Todos</option>
                <option value="P" @if($level==="P") selected @endif>Principal</option>
                <option value="M" @if($level==="M") selected @endif>Menu</option>
                <option value="L" @if($level==="L") selected @endif>Login</option>
            </select>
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
            <label for="orderBy" class="mb-1 block text-xs font-medium text-[#49454F]">Ordenar por</label>
            <select name="orderBy" id="orderBy" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20">
                <option value="created" @if($orderBy==="created") selected @endif>Mais recente</option>
                <option value="titulo" @if($orderBy==="titulo") selected @endif>Título</option>
            </select>
        </div>
        <div class="flex flex-col flex-1 min-w-30">
            <label for="order" class="mb-1 block text-xs font-medium text-[#49454F]">Ordem</label>
            <select name="order" id="order" class="h-11 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-3 text-sm text-[#1D1B20] outline-none transition focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20">
                <option value="desc" @if($order==="desc") selected @endif>Decrescente</option>
                <option value="asc" @if($order==="asc") selected @endif>Crescente</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-full bg-[#273F5B] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
                <i class="fa-solid fa-filter"></i> Filtrar
            </button>
        </div>
    </form>
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-0 overflow-x-auto border border-[#CAC4D0]">
        <table class="min-w-[1180px] w-full divide-y divide-[#E7E0EC] text-sm">
            <thead class="bg-[#F7F2FA]">
                <tr>
                    <th class="w-28 px-4 py-3 text-center text-xs font-semibold uppercase text-[#49454F]">Editar</th>
                    <th class="w-32 px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Cliente</th>
                    <th class="w-36 px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Produtos</th>
                    <th class="w-48 px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Tela</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Título</th>
                    <th class="w-40 px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Data de Criação</th>
                    <th class="w-28 px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Status</th>
                    <th class="w-24 px-4 py-3 text-center text-xs font-semibold uppercase text-[#49454F]">Deletar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E7E0EC]">
                @forelse($informatives as $informative)
                <tr class="text-[#1D1B20] transition hover:bg-[#F7F2FA]">
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ route('informatives.show', $informative->id) }}" title="Visualizar" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#273F5B] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-eye"></i></a>
                            <a href="{{ route('informatives.edit', $informative->id) }}" title="Editar" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#6750A4] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-pen-to-square"></i></a>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @if($informative->companyClient)
                            <div class="font-medium text-[#1D1B20]">{{ $informative->companyClient->nome_fantasia }}</div>
                            <div class="mt-0.5 text-xs text-[#79747E]">ID {{ $informative->empresas_clientes_id }}</div>
                        @else
                            <span class="font-medium text-[#273F5B]">{{ $informative->empresas_clientes_id }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-medium">{{ $informative->product->nome ?? $informative->produtos_id }}</td>
                    <td class="px-4 py-3">
                        @if((int) $informative->tabelas_flex_id === 0)
                            Tela Principal
                        @else
                            {{ $informative->flexTable->nome ?? 'Tela '.$informative->tabelas_flex_id }}
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="max-w-[440px] font-medium text-[#1D1B20]">{{ $informative->titulo }}</div>
                        <div class="mt-1 text-xs text-[#79747E]">{{ $informative->informativeType->descricao ?? 'Tipo '.$informative->tipo_informativo_id }} | {{ ['P' => 'Principal', 'M' => 'Menu', 'L' => 'Login'][$informative->nivel] ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        @if($informative->created)
                            <div>{{ \Carbon\Carbon::parse($informative->created)->format('d/m/Y') }}</div>
                            <div class="mt-0.5 text-xs text-[#79747E]">{{ \Carbon\Carbon::parse($informative->created)->format('H:i:s') }}</div>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if($informative->status)
                            <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700"><i class="fa-solid fa-circle text-[8px]"></i> Ativo</span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700"><i class="fa-regular fa-circle text-[8px]"></i> Inativo</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <form action="{{ route('informatives.destroy', $informative->id) }}" method="POST" class="inline-block delete-informative-form">
                            @csrf
                            @method('DELETE')
                            <button type="button" title="Remover" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-red-700 transition hover:bg-red-50">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="py-8 text-center text-[#79747E]">Nenhum informativo encontrado.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mt-2 gap-2">
        <div class="text-sm font-medium text-[#49454F]">
            Mostrando {{ $informatives->firstItem() }} a {{ $informatives->lastItem() }} de {{ $total }} resultados
        </div>
        <div>
            {{ $informatives->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.delete-informative-form').forEach(function(form) {
        form.querySelector('button[type="button"]').addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Confirmar exclusão',
                text: 'Tem certeza que deseja excluir este informativo? Esta ação não poderá ser desfeita.',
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
