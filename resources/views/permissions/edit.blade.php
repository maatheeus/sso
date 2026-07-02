@extends('layouts.app')

@php
    $actionLabel = fn (string $acao): string => \App\Enums\PermissionAction::tryFrom($acao)?->label() ?? \Illuminate\Support\Str::ucfirst($acao);
    $checkboxClass = 'h-[18px] w-[18px] cursor-pointer rounded border-[#79747E] accent-[#273F5B]';
@endphp

@section('content')
<div class="w-full">
    <div class="mb-6 bg-[#FFFBFE] rounded-lg shadow-sm p-6 border border-[#CAC4D0]">
        <div class="flex items-center gap-4">
            <a href="{{ route('permissions.index') }}" title="Voltar" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[#273F5B] transition hover:bg-[#EADDFF]">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-shield-halved text-lg"></i>
            </span>
            <div>
                <h1 class="text-xl font-semibold text-[#1D1B20]">{{ $group->nome }}</h1>
                <p class="mt-1 text-sm text-[#79747E]">Marque as ações que este grupo pode executar em cada tela. Use os atalhos de linha e coluna para seleção em massa.</p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('permissions.update', $group->id) }}" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        @foreach($modules as $module)
            <div class="bg-[#FFFBFE] rounded-lg shadow-sm border border-[#CAC4D0] overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#E7E0EC] bg-[#F7F2FA] px-6 py-4">
                    <h2 class="flex items-center gap-3 font-semibold text-[#1D1B20]">
                        <i class="fa-solid {{ $module->slug === 'admin' ? 'fa-gears' : 'fa-layer-group' }} text-[#273F5B]"></i>
                        {{ $module->nome }}
                    </h2>
                    <span data-module-counter="{{ $module->id }}" class="rounded-full bg-[#EADDFF] px-3 py-1 text-xs font-semibold text-[#273F5B]"></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#E7E0EC]">
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-[#49454F]">Tela</th>
                                @foreach($actions as $action)
                                    <th class="px-3 py-3 text-center">
                                        <label class="flex cursor-pointer flex-col items-center gap-2 text-xs font-semibold uppercase text-[#49454F]">
                                            {{ $actionLabel($action) }}
                                            <input type="checkbox" data-col-toggle data-module="{{ $module->id }}" data-action="{{ $action }}"
                                                title="Marcar/desmarcar coluna" class="{{ $checkboxClass }}">
                                        </label>
                                    </th>
                                @endforeach
                                <th class="px-3 py-3 text-center text-xs font-semibold uppercase text-[#49454F]">Tudo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E0EC]">
                            @foreach($module->screens as $screen)
                                <tr class="transition hover:bg-[#F7F2FA]">
                                    <td class="px-6 py-3 font-medium text-[#1D1B20]">{{ $screen->nome }}</td>
                                    @foreach($actions as $action)
                                        @php $permission = $screen->permissions->firstWhere('acao', $action); @endphp
                                        <td class="px-3 py-3 text-center">
                                            @if($permission)
                                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                                    data-perm data-module="{{ $module->id }}" data-screen="{{ $screen->id }}" data-action="{{ $action }}"
                                                    title="{{ $permission->nome }}"
                                                    @checked(in_array($permission->id, old('permissions', $assigned)))
                                                    class="{{ $checkboxClass }}">
                                            @else
                                                <span class="text-[#CAC4D0]" title="Ação não disponível para esta tela">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-3 text-center">
                                        <input type="checkbox" data-row-toggle data-screen="{{ $screen->id }}"
                                            title="Marcar/desmarcar linha" class="{{ $checkboxClass }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="sticky bottom-4 z-10">
            <div class="flex flex-col gap-3 rounded-lg border border-[#CAC4D0] bg-[#FFFBFE]/95 px-6 py-4 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
                <span id="selected-counter" class="text-sm font-medium text-[#49454F]"></span>
                <div class="flex justify-end gap-3">
                    <a href="{{ route('permissions.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
                    <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
                        <i class="fa-solid fa-check"></i> Salvar
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const perms = Array.from(document.querySelectorAll('[data-perm]'));
    const rowToggles = Array.from(document.querySelectorAll('[data-row-toggle]'));
    const colToggles = Array.from(document.querySelectorAll('[data-col-toggle]'));
    const counter = document.getElementById('selected-counter');
    const moduleCounters = Array.from(document.querySelectorAll('[data-module-counter]'));

    function permsFor(filter) {
        return perms.filter(function (perm) {
            return Object.entries(filter).every(function (entry) {
                return perm.dataset[entry[0]] === String(entry[1]);
            });
        });
    }

    function refresh() {
        const checked = perms.filter(function (perm) { return perm.checked; }).length;
        counter.textContent = checked + ' de ' + perms.length + ' permissões selecionadas';

        moduleCounters.forEach(function (badge) {
            const list = permsFor({ module: badge.dataset.moduleCounter });
            const marked = list.filter(function (perm) { return perm.checked; }).length;
            badge.textContent = marked + ' / ' + list.length;
        });

        rowToggles.forEach(function (toggle) {
            const list = permsFor({ screen: toggle.dataset.screen });
            const marked = list.filter(function (perm) { return perm.checked; }).length;
            toggle.checked = list.length > 0 && marked === list.length;
            toggle.indeterminate = marked > 0 && marked < list.length;
        });

        colToggles.forEach(function (toggle) {
            const list = permsFor({ module: toggle.dataset.module, action: toggle.dataset.action });
            const marked = list.filter(function (perm) { return perm.checked; }).length;
            toggle.checked = list.length > 0 && marked === list.length;
            toggle.indeterminate = marked > 0 && marked < list.length;
        });
    }

    perms.forEach(function (perm) { perm.addEventListener('change', refresh); });

    rowToggles.forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            permsFor({ screen: toggle.dataset.screen }).forEach(function (perm) { perm.checked = toggle.checked; });
            refresh();
        });
    });

    colToggles.forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            permsFor({ module: toggle.dataset.module, action: toggle.dataset.action }).forEach(function (perm) { perm.checked = toggle.checked; });
            refresh();
        });
    });

    refresh();
});
</script>
@endpush
