@php
    $isEdit = isset($faq);
    $fieldClass = 'mt-1 block h-12 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $textareaClass = 'mt-1 block min-h-40 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 py-3 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $labelClass = 'block text-sm font-medium text-[#49454F]';
@endphp
<form method="POST" action="{{ $isEdit ? route('faqs.update', $faq->id) : route('faqs.store') }}" class="flex flex-col gap-5">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div>
        <label for="question" class="{{ $labelClass }}">Pergunta <span class="text-red-600 font-bold">*</span></label>
        <input id="question" name="question" type="text" value="{{ old('question', $faq->pergunta ?? '') }}" required maxlength="255" autofocus class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="answer" class="{{ $labelClass }}">Resposta</label>
        <textarea id="answer" name="answer" class="{{ $textareaClass }}">{{ old('answer', $faq->resposta ?? '') }}</textarea>
    </div>
    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
        <div>
            <label for="tag" class="{{ $labelClass }}">Tag</label>
            <input id="tag" name="tag" type="text" value="{{ old('tag', $faq->tag ?? '') }}" maxlength="100" class="{{ $fieldClass }}">
        </div>
        <div>
            <label for="user_id" class="{{ $labelClass }}">Usuário</label>
            <input id="user_id" name="user_id" type="number" min="1" value="{{ old('user_id', $faq->usuario_id ?? '') }}" class="{{ $fieldClass }}" placeholder="{{ auth()->id() }}">
        </div>
        <div>
            <label for="status" class="{{ $labelClass }}">Status <span class="text-red-600 font-bold">*</span></label>
            <select id="status" name="status" class="{{ $fieldClass }}">
                <option value="1" @if(old('status', $faq->status ?? 1)==1) selected @endif>Ativo</option>
                <option value="0" @if(old('status', $faq->status ?? 1)==0) selected @endif>Inativo</option>
            </select>
        </div>
    </div>
    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('faqs.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>
