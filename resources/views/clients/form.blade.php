@php
    $isEdit = isset($client);
    $fieldClass = 'mt-1 block h-12 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $labelClass = 'block text-sm font-medium text-[#49454F]';
    $sectionClass = 'pb-6';
    $sectionTitleClass = 'mb-4 text-sm font-semibold uppercase tracking-wide text-[#49454F]';
@endphp
<form method="POST" action="{{ $isEdit ? route('clients.update', $client->id) : route('clients.store') }}" class="flex flex-col gap-6">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="{{ $sectionClass }}">
        <h2 class="{{ $sectionTitleClass }}">Identificação</h2>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="nome_fantasia" class="{{ $labelClass }}">Nome Fantasia <span class="text-red-600 font-bold">*</span></label>
                <input id="nome_fantasia" name="nome_fantasia" type="text" value="{{ old('nome_fantasia', $client->nome_fantasia ?? '') }}" required maxlength="255" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="cnpj" class="{{ $labelClass }}">CNPJ</label>
                <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj', $client->cnpj ?? '') }}" maxlength="50" placeholder="00.000.000/0000-00" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="status" class="{{ $labelClass }}">Status <span class="text-red-600 font-bold">*</span></label>
                <select id="status" name="status" class="{{ $fieldClass }}">
                    <option value="1" @selected(old('status', $client->status ?? 1) == 1)>Ativo</option>
                    <option value="0" @selected(old('status', $client->status ?? 1) == 0)>Inativo</option>
                </select>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('clients.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>
