@php
    $isEdit = isset($informative);
    $fieldClass = 'mt-1 block h-12 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $labelClass = 'block text-sm font-medium text-[#49454F]';
@endphp
<form method="POST" action="{{ $isEdit ? route('informatives.update', $informative->id) : route('informatives.store') }}" class="flex flex-col gap-5">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div>
        <label for="level" class="{{ $labelClass }}">Nível <span class="text-red-600 font-bold">*</span></label>
        <select id="level" name="level" class="{{ $fieldClass }}">
            <option value="P" @if(old('level', $informative->nivel ?? 'P')==='P') selected @endif>Principal</option>
            <option value="M" @if(old('level', $informative->nivel ?? 'P')==='M') selected @endif>Menu</option>
            <option value="L" @if(old('level', $informative->nivel ?? 'P')==='L') selected @endif>Login</option>
        </select>
    </div>
    <div>
        <label for="title" class="{{ $labelClass }}">Título <span class="text-red-600 font-bold">*</span></label>
        <input id="title" name="title" type="text" value="{{ old('title', $informative->titulo ?? '') }}" required maxlength="255" autofocus class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="text" class="{{ $labelClass }}">Texto</label>
        <textarea id="text" name="text" rows="8" class="mt-1 block w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 py-3 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20">{{ old('text', $informative->texto ?? '') }}</textarea>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label for="informative_type_id" class="{{ $labelClass }}">Tipo do Informativo <span class="text-red-600 font-bold">*</span></label>
            <input id="informative_type_id" name="informative_type_id" type="number" min="0" value="{{ old('informative_type_id', $informative->tipo_informativo_id ?? 1) }}" required class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="flex_table_id" class="{{ $labelClass }}">Tabela Flex <span class="text-red-600 font-bold">*</span></label>
            <input id="flex_table_id" name="flex_table_id" type="number" min="0" value="{{ old('flex_table_id', $informative->tabelas_flex_id ?? 0) }}" required class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="product_id" class="{{ $labelClass }}">Produto <span class="text-red-600 font-bold">*</span></label>
            <input id="product_id" name="product_id" type="number" min="0" value="{{ old('product_id', $informative->produtos_id ?? 10) }}" required class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="client_company_id" class="{{ $labelClass }}">Empresa Cliente <span class="text-red-600 font-bold">*</span></label>
            <input id="client_company_id" name="client_company_id" type="number" min="0" value="{{ old('client_company_id', $informative->empresas_clientes_id ?? 0) }}" required class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="start_date" class="{{ $labelClass }}">Data Inicial</label>
            <input id="start_date" name="start_date" type="datetime-local" value="{{ old('start_date', isset($informative) && $informative->data_inicio ? \Carbon\Carbon::parse($informative->data_inicio)->format('Y-m-d\TH:i') : '') }}" class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="end_date" class="{{ $labelClass }}">Data Final</label>
            <input id="end_date" name="end_date" type="datetime-local" value="{{ old('end_date', isset($informative) && $informative->data_fim ? \Carbon\Carbon::parse($informative->data_fim)->format('Y-m-d\TH:i') : '') }}" class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="periodicity_days" class="{{ $labelClass }}">Periodicidade em Dias</label>
            <input id="periodicity_days" name="periodicity_days" type="number" min="0" value="{{ old('periodicity_days', $informative->periodicidade_dias ?? '') }}" class="{{ $fieldClass }}">
        </div>
    </div>
    <div>
        <label for="status" class="{{ $labelClass }}">Status <span class="text-red-600 font-bold">*</span></label>
        <select id="status" name="status" class="{{ $fieldClass }}">
            <option value="1" @if(old('status', $informative->status ?? 1)==1) selected @endif>Ativo</option>
            <option value="0" @if(old('status', $informative->status ?? 1)==0) selected @endif>Inativo</option>
        </select>
    </div>
    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('informatives.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>
