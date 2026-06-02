@php
    $isEdit = isset($client);
    $fieldClass = 'mt-1 block h-12 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $labelClass = 'block text-sm font-medium text-[#49454F]';
@endphp
<form method="POST" action="{{ $isEdit ? route('clients.update', $client->id) : route('clients.store') }}" class="flex flex-col gap-5">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div>
        <label for="name" class="{{ $labelClass }}">Nome <span class="text-red-600 font-bold">*</span></label>
        <input id="name" name="name" type="text" value="{{ old('name', $client->nome ?? '') }}" required maxlength="50" autofocus class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="description" class="{{ $labelClass }}">Descrição</label>
        <input id="description" name="description" type="text" value="{{ old('description', $client->descricao ?? '') }}" maxlength="50" class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="photo" class="{{ $labelClass }}">Foto</label>
        <input id="photo" name="photo" type="text" value="{{ old('photo', $client->foto ?? '') }}" maxlength="50" placeholder="Nome do arquivo da imagem" class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="status" class="{{ $labelClass }}">Status <span class="text-red-600 font-bold">*</span></label>
        <select id="status" name="status" class="{{ $fieldClass }}">
            <option value="1" @if(old('status', $client->status ?? 1)==1) selected @endif>Ativo</option>
            <option value="0" @if(old('status', $client->status ?? 1)==0) selected @endif>Inativo</option>
        </select>
    </div>
    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('clients.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>
