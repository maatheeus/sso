@php
    $isEdit = isset($user);
@endphp
<form method="POST" action="{{ $isEdit ? route('users.update', $user->id) : route('users.store') }}" class="flex flex-col gap-4">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nome <span class="text-red-600 font-bold">*</span></label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->nome ?? '') }}" required autofocus class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
    </div>
    <div>
        <label for="username" class="block text-sm font-medium text-gray-700">Login <span class="text-red-600 font-bold">*</span></label>
        <input id="username" name="username" type="text" value="{{ old('username', $user->login ?? '') }}" required maxlength="255" placeholder="Digite o login do usuário" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
    </div>
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email <span class="text-red-600 font-bold">*</span></label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
    </div>
    <div>
        <label for="phone" class="block text-sm font-medium text-gray-700">Celular <span class="text-red-600 font-bold">*</span></label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->celular ?? '') }}" required maxlength="15" placeholder="(99) 99999-9999" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
    </div>
    <div>
        <label for="group_id" class="block text-sm font-medium text-gray-700">Grupo <span class="text-red-600 font-bold">*</span></label>
        <select id="group_id" name="group_id" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base" required>
            <option value="">Selecione...</option>
            @foreach($groups as $group)
                <option value="{{ $group->id }}" @if(old('group_id', $user->grupo_id ?? '') == $group->id) selected @endif>{{ $group->nome_fantasia }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="can_access_systems" class="block text-sm font-medium text-gray-700">Acessar Sistemas? <span class="text-red-600 font-bold">*</span></label>
        <select id="can_access_systems" name="can_access_systems" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base" required>
            <option value="1" @if(old('can_access_systems', $user->acessarSistemas ?? '') == '1') selected @endif>Sim</option>
            <option value="0" @if(old('can_access_systems', $user->acessarSistemas ?? '') == '0') selected @endif>Não</option>
        </select>
        <div class="text-xs text-blue-700 mt-1 flex items-center gap-1">
            <svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z"/></svg>
            Se estiver <span class="font-semibold">ativo</span>, o usuário terá acesso a <span class="font-semibold">todos os sistemas da empresa</span>.
        </div>
    </div>
    <div>
        <label for="status" class="block text-sm font-medium text-gray-700">Status <span class="text-red-600 font-bold">*</span></label>
        <select id="status" name="status" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
            <option value="1" @if(old('status', $user->status ?? 1)==1) selected @endif>Ativo</option>
            <option value="0" @if(old('status', $user->status ?? 1)==0) selected @endif>Inativo</option>
        </select>
    </div>
    <div>
        <label for="password" class="block text-sm font-medium text-gray-700">Senha @if($isEdit)<span class="text-xs text-gray-400">(preencha para alterar)</span>@endif <span class="text-red-600 font-bold">*</span></label>
        <div class="flex gap-2 items-center">
            <input id="password" name="password" type="password" @if(!$isEdit) required @endif class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
            <button type="button" id="generate-password" class="px-2 py-1 bg-gray-200 rounded text-xs font-semibold hover:bg-gray-300">Gerar senha</button>
            <button type="button" id="copy-password" class="px-2 py-1 bg-gray-200 rounded text-xs font-semibold hover:bg-gray-300">Copiar</button>
        </div>
        <div id="copied-tooltip" class="fixed left-1/2 top-8 z-50 -translate-x-1/2 px-4 py-2 rounded bg-green-600 text-white text-sm font-semibold shadow-lg opacity-0 pointer-events-none transition-opacity duration-300">Senha copiada!</div>
    </div>
    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirmação de Senha <span class="text-red-600 font-bold">*</span></label>
        <input id="password_confirmation" name="password_confirmation" type="password" @if(!$isEdit) required @endif class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
    </div>
    <div class="flex justify-end gap-2">
        <a href="{{ route('users.index') }}" class="px-4 py-2 rounded bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold">Cancelar</a>
        <button type="submit" class="px-4 py-2 rounded bg-blue-600 hover:bg-blue-700 text-white font-semibold">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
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
    document.getElementById('generate-password').onclick = function() {
        const pwd = generatePassword();
        document.getElementById('password').value = pwd;
        document.getElementById('password_confirmation').value = pwd;
    };
    document.getElementById('copy-password').onclick = function() {
        const pwd = document.getElementById('password').value;
        if (pwd) {
            navigator.clipboard.writeText(pwd);
            const tooltip = document.getElementById('copied-tooltip');
            tooltip.classList.remove('opacity-0');
            tooltip.classList.add('opacity-100');
            setTimeout(() => {
                tooltip.classList.remove('opacity-100');
                tooltip.classList.add('opacity-0');
            }, 1800);
        }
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
