@extends('layouts.app')

@section('content')
    @if(session('success'))
        <div class="mb-4">
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        </div>
    @endif
<div class="flex flex-col gap-6">
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm flex items-center justify-between px-6 py-4 border border-[#CAC4D0]">
        <h1 class="text-xl font-semibold text-[#1D1B20] flex items-center gap-3">
            <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-shield-halved text-lg"></i>
            </span>
            Permissões por Grupo
        </h1>
    </div>
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-0 overflow-x-auto border border-[#CAC4D0]">
        <table class="min-w-full divide-y divide-[#E7E0EC] text-sm">
            <thead class="bg-[#F7F2FA]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">ID</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Grupo</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Permissões</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-[#49454F]">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E7E0EC]">
                @forelse($groups as $group)
                <tr class="text-[#1D1B20] transition hover:bg-[#F7F2FA]">
                    <td class="px-4 py-3">{{ $group->id }}</td>
                    <td class="px-4 py-3 font-medium">{{ $group->nome }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#EADDFF] px-3 py-1 text-xs font-semibold text-[#273F5B]">
                            <i class="fa-solid fa-key text-[10px]"></i> {{ $group->permissions_count }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <a href="{{ route('permissions.edit', $group->id) }}" title="Gerenciar permissões" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#6750A4] transition hover:bg-[#EADDFF]"><i class="fa-solid fa-pen-to-square"></i></a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-8 text-center text-[#79747E]">Nenhum grupo encontrado.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
