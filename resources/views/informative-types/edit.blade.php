@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-2xl">
    <div class="bg-[#FFFBFE] rounded-lg shadow-sm p-8 border border-[#CAC4D0] w-full">
        <div class="flex items-center gap-4 border-b border-[#E7E0EC] pb-5">
            <span class="h-12 w-12 rounded-lg bg-[#EADDFF] text-[#273F5B] flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-tags text-lg"></i>
            </span>
            <div>
                <h1 class="text-xl font-semibold text-[#1D1B20]">Editar Tipo de Informativo</h1>
                <p class="mt-1 text-sm text-[#79747E]">Atualize as informações cadastrais do tipo de informativo.</p>
            </div>
        </div>
        <div class="mt-6">
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @include('informative-types.form')
        </div>
    </div>
</div>
@endsection
