@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-8 border border-[#CAC4D0] w-full">
        <div class="flex items-center justify-between gap-4 border-b border-[#E7E0EC] pb-5">
            <div class="flex items-center gap-4">
                <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                    <i class="fa-solid fa-newspaper text-lg"></i>
                </span>
                <div>
                    <h1 class="text-xl font-semibold text-[#1D1B20]">Visualizar Informativo</h1>
                    <p class="mt-1 text-sm text-[#79747E]">Confira as informações cadastradas.</p>
                </div>
            </div>
            <a href="{{ route('informatives.index') }}" class="inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-semibold text-[#273F5B] transition hover:bg-[#EADDFF] focus:outline-none focus:ring-2 focus:ring-[#273F5B]/20">Voltar</a>
        </div>

        <dl class="mt-6 grid grid-cols-1 gap-4">
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Título</dt>
                <dd class="mt-1 text-sm font-medium text-[#1D1B20]">{{ $informative->titulo }}</dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Nível</dt>
                <dd class="mt-1 text-sm text-[#1D1B20]">{{ ['P' => 'Principal', 'M' => 'Menu', 'L' => 'Login'][$informative->nivel] ?? '-' }}</dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Texto</dt>
                <dd class="mt-1 text-sm text-[#1D1B20]">{!! $informative->texto ?: '-' !!}</dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Status</dt>
                <dd class="mt-2">
                    @if($informative->status)
                        <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700"><i class="fa-solid fa-circle text-[8px]"></i> Ativo</span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700"><i class="fa-regular fa-circle text-[8px]"></i> Inativo</span>
                    @endif
                </dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Criado em</dt>
                <dd class="mt-1 text-sm text-[#1D1B20]">{{ $informative->created ? \Carbon\Carbon::parse($informative->created)->format('d/m/Y H:i') : '-' }}</dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Período</dt>
                <dd class="mt-1 text-sm text-[#1D1B20]">
                    {{ $informative->data_inicio ? \Carbon\Carbon::parse($informative->data_inicio)->format('d/m/Y H:i') : '-' }}
                    até
                    {{ $informative->data_fim ? \Carbon\Carbon::parse($informative->data_fim)->format('d/m/Y H:i') : '-' }}
                </dd>
            </div>
            <div class="rounded-lg border border-[#E7E0EC] bg-white px-4 py-3">
                <dt class="text-xs font-semibold uppercase text-[#79747E]">Dados do Banco</dt>
                <dd class="mt-1 text-sm text-[#1D1B20]">
                    Tipo: {{ $informative->tipo_informativo_id }} |
                    Tabela Flex: {{ $informative->tabelas_flex_id }} |
                    Produto: {{ $informative->produtos_id }} |
                    Empresa Cliente: {{ $informative->empresas_clientes_id }} |
                    Periodicidade: {{ $informative->periodicidade_dias ?? '-' }}
                </dd>
            </div>
        </dl>
    </div>
</div>
@endsection
