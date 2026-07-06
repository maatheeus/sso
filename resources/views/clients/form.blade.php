@php
    $isEdit = isset($client);
    $fieldClass = 'mt-1 block h-12 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $textareaClass = 'mt-1 block min-h-24 w-full rounded-lg border border-[#79747E] bg-[#FFFBFE] px-4 py-3 text-base text-[#1D1B20] outline-none transition placeholder:text-[#79747E] focus:border-[#273F5B] focus:ring-2 focus:ring-[#273F5B]/20';
    $labelClass = 'block text-sm font-medium text-[#49454F]';
    $sectionClass = 'border-b border-[#E7E0EC] pb-6';
    $sectionTitleClass = 'mb-4 text-sm font-semibold uppercase tracking-wide text-[#49454F]';
    $drivers = ['mssql' => 'SQL Server', 'mysqli' => 'MySQL', 'postgres' => 'PostgreSQL', 'postgre' => 'PostgreSQL (legado)'];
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
                <label for="company_client_id" class="{{ $labelClass }}">Empresa Cliente</label>
                <select id="company_client_id" name="company_client_id" class="{{ $fieldClass }}">
                    <option value="">Selecione...</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_client_id', $client->empresas_clientes_id ?? '') == $company->id)>{{ $company->nome_fantasia }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="product_id" class="{{ $labelClass }}">Produto</label>
                <select id="product_id" name="product_id" class="{{ $fieldClass }}">
                    <option value="">Selecione...</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id', $client->produtos_id ?? '') == $product->id)>{{ $product->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="company_code" class="{{ $labelClass }}">Código da Empresa</label>
                <input id="company_code" name="company_code" type="text" value="{{ old('company_code', $client->codigo_empresa ?? '') }}" maxlength="10" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="description" class="{{ $labelClass }}">Descrição</label>
                <input id="description" name="description" type="text" value="{{ old('description', $client->descricao ?? '') }}" maxlength="50" placeholder="Nome amigável do cadastro" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="cnpj" class="{{ $labelClass }}">CNPJ</label>
                <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj', $client->cnpj ?? '') }}" maxlength="50" placeholder="00.000.000/0000-00" class="{{ $fieldClass }}">
            </div>
        </div>
    </div>

    @unless($isEdit)
    <div class="{{ $sectionClass }}">
        <h2 class="{{ $sectionTitleClass }}">Conexão</h2>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <label for="database_name" class="{{ $labelClass }}">Nome do Banco <span class="text-red-600 font-bold">*</span></label>
                <input id="database_name" name="database_name" type="text" value="{{ old('database_name', $client->nome_banco ?? '') }}" required maxlength="100" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="host" class="{{ $labelClass }}">Host</label>
                <input id="host" name="host" type="text" value="{{ old('host', $client->host ?? '') }}" maxlength="50" placeholder="IP ou hostname" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="driver" class="{{ $labelClass }}">Driver</label>
                <select id="driver" name="driver" class="{{ $fieldClass }}">
                    <option value="">Selecione...</option>
                    @foreach($drivers as $value => $label)
                        <option value="{{ $value }}" @selected(old('driver', $client->driver_db ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="username" class="{{ $labelClass }}">Usuário <span class="text-red-600 font-bold">*</span></label>
                <input id="username" name="username" type="text" value="{{ old('username', $client->usuario ?? '') }}" required maxlength="100" autocomplete="off" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="password" class="{{ $labelClass }}">Senha @unless($isEdit)<span class="text-red-600 font-bold">*</span>@endunless</label>
                <input id="password" name="password" type="password" @unless($isEdit) required @endunless maxlength="100" autocomplete="new-password" placeholder="{{ $isEdit ? 'Deixe em branco para manter a atual' : '' }}" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="master_user" class="{{ $labelClass }}">Usuário Master</label>
                <input id="master_user" name="master_user" type="text" value="{{ old('master_user', $client->usuario_master ?? '') }}" maxlength="10" class="{{ $fieldClass }}">
            </div>
        </div>
    </div>
    @endunless

    <div class="{{ $sectionClass }}">
        <h2 class="{{ $sectionTitleClass }}">Ativação e Acesso</h2>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="status" class="{{ $labelClass }}">Status <span class="text-red-600 font-bold">*</span></label>
                <select id="status" name="status" class="{{ $fieldClass }}">
                    <option value="1" @selected(old('status', $client->status ?? 1) == 1)>Ativo</option>
                    <option value="0" @selected(old('status', $client->status ?? 1) == 0)>Inativo</option>
                </select>
            </div>
            <div>
                <label for="internal" class="{{ $labelClass }}">Interno <span class="text-red-600 font-bold">*</span></label>
                <select id="internal" name="internal" class="{{ $fieldClass }}">
                    <option value="0" @selected(old('internal', $client->interno ?? 0) == 0)>Não</option>
                    <option value="1" @selected(old('internal', $client->interno ?? 0) == 1)>Sim</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="client_url" class="{{ $labelClass }}">URL do Cliente</label>
                <input id="client_url" name="client_url" type="text" value="{{ old('client_url', $client->url_cliente ?? '') }}" maxlength="255" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="activation_deadline" class="{{ $labelClass }}">Prazo de Ativação</label>
                <input id="activation_deadline" name="activation_deadline" type="date" value="{{ old('activation_deadline', $client->prazo_ativacao ?? '') }}" class="{{ $fieldClass }}">
            </div>
            <div>
                <label for="block_date" class="{{ $labelClass }}">Data de Bloqueio</label>
                <input id="block_date" name="block_date" type="date" value="{{ old('block_date', $client->data_bloquear ?? '') }}" class="{{ $fieldClass }}">
            </div>
            <div class="md:col-span-2">
                <label for="activation_note" class="{{ $labelClass }}">Observação de Ativação</label>
                <textarea id="activation_note" name="activation_note" class="{{ $textareaClass }}">{{ old('activation_note', $client->observacao_ativacao ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('clients.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Cancelar</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-[#273F5B] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3147] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/30">{{ $isEdit ? 'Salvar' : 'Criar' }}</button>
    </div>
</form>
