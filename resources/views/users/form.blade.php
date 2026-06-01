@php
    $isEdit = isset($user);
    $fieldClass = 'mt-1 block h-12 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $labelClass = 'block text-sm font-medium text-[#49454F]';
@endphp
<form method="POST" action="{{ $isEdit ? route('users.update', $user->id) : route('users.store') }}" class="flex flex-col gap-5">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div>
        <label for="name" class="{{ $labelClass }}">Nome <span class="text-red-600 font-bold">*</span></label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->nome ?? '') }}" required autofocus class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="username" class="{{ $labelClass }}">Login <span class="text-red-600 font-bold">*</span></label>
        <input id="username" name="username" type="text" value="{{ old('username', $user->login ?? '') }}" required maxlength="255" placeholder="Digite o login do usuário" class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="email" class="{{ $labelClass }}">Email <span class="text-red-600 font-bold">*</span></label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="phone" class="{{ $labelClass }}">Celular <span class="text-red-600 font-bold">*</span></label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->celular ?? '') }}" required maxlength="15" placeholder="(99) 99999-9999" class="{{ $fieldClass }}">
    </div>
    <div>
        <label for="group_id" class="{{ $labelClass }}">Grupo <span class="text-red-600 font-bold">*</span></label>
        <select id="group_id" name="group_id" class="{{ $fieldClass }}" required>
            <option value="">Selecione...</option>
            @foreach($groups as $group)
                <option value="{{ $group->id }}" @if(old('group_id', $user->grupo_id ?? '') == $group->id) selected @endif>{{ $group->nome_fantasia }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="can_access_systems" class="{{ $labelClass }}">Acessar Sistemas? <span class="text-red-600 font-bold">*</span></label>
        <select id="can_access_systems" name="can_access_systems" class="{{ $fieldClass }}" required>
            <option value="1" @if(old('can_access_systems', $user->acessarSistemas ?? '') == '1') selected @endif>Sim</option>
            <option value="0" @if(old('can_access_systems', $user->acessarSistemas ?? '') == '0') selected @endif>Não</option>
        </select>
        <div class="mt-3 flex items-start gap-3 rounded-lg border border-[#D0BCFF] bg-[#F7F2FA] px-4 py-3 text-sm text-[#273F5B]">
            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#EADDFF] text-xs">
                <i class="fa-solid fa-circle-info"></i>
            </span>
            <span class="leading-5">
                Se estiver <span class="font-semibold">ativo</span>, o usuário terá acesso a <span class="font-semibold">todos os sistemas da empresa</span>.
            </span>
        </div>
    </div>
    <div>
        <label for="status" class="{{ $labelClass }}">Status <span class="text-red-600 font-bold">*</span></label>
        <select id="status" name="status" class="{{ $fieldClass }}">
            <option value="1" @if(old('status', $user->status ?? 1)==1) selected @endif>Ativo</option>
            <option value="0" @if(old('status', $user->status ?? 1)==0) selected @endif>Inativo</option>
        </select>
    </div>
    <div>
        <label for="password" class="{{ $labelClass }}">Senha @if($isEdit)<span class="text-xs text-[#79747E]">(preencha para alterar)</span>@endif <span class="text-red-600 font-bold">*</span></label>
        <div class="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center">
            <input id="password" name="password" type="password" @if(!$isEdit) required @endif class="{{ $fieldClass }} mt-0">
            <button type="button" id="generate-copy-password" class="inline-flex h-10 min-w-40 items-center justify-center gap-2 rounded-full bg-[#273F5B] px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                Gerar e copiar
            </button>
        </div>
        <div id="copied-tooltip" class="fixed left-1/2 top-8 z-50 -translate-x-1/2 px-4 py-2 rounded bg-green-600 text-white text-sm font-semibold shadow-lg opacity-0 pointer-events-none transition-opacity duration-300">Senha copiada!</div>
    </div>
    <div>
        <label for="password_confirmation" class="{{ $labelClass }}">Confirmação de Senha <span class="text-red-600 font-bold">*</span></label>
        <input id="password_confirmation" name="password_confirmation" type="password" @if(!$isEdit) required @endif class="{{ $fieldClass }}">
    </div>
    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('users.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>

<script>
    function generatePassword(length = 12) {
        const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%&*';
        let pass = '';
        for (let i = 0; i < length; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return pass;
    }
    document.getElementById('generate-copy-password').onclick = async function() {
        const pwd = generatePassword();
        document.getElementById('password').value = pwd;
        document.getElementById('password_confirmation').value = pwd;

        try {
            navigator.clipboard.writeText(pwd);
        } catch (error) {
            console.error('Não foi possível copiar a senha.', error);
        }

        const tooltip = document.getElementById('copied-tooltip');
        tooltip.textContent = 'Senha gerada e copiada!';
        tooltip.classList.remove('opacity-0');
        tooltip.classList.add('opacity-100');
        setTimeout(() => {
            tooltip.classList.remove('opacity-100');
            tooltip.classList.add('opacity-0');
        }, 1800);
    };
    // Máscara de telefone brasileiro para celular
    document.getElementById('phone').addEventListener('input', function(e) {
        let x = e.target.value.replace(/\D/g, '').slice(0, 11);
        if (x.length > 0) x = '(' + x;
        if (x.length > 3) x = x.slice(0, 3) + ') ' + x.slice(3);
        if (x.length > 10) x = x.slice(0, 10) + '-' + x.slice(10);
        e.target.value = x;
    });
    document.getElementById('password').addEventListener('input', function(e) {
        const confirm = document.getElementById('password_confirmation');
        if (!confirm.value) {
            confirm.value = e.target.value;
        }
    });
</script>
