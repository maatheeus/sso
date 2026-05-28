@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-4">
    <h1 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-house"></i>
        @if(auth()->check())
            Bem-vindo, {{ auth()->user()->name ?? auth()->user()->login }}!
        @else
            Bem-vindo!
        @endif
    </h1>
    <div class="bg-white rounded-lg shadow p-6 mt-2">
        <p class="text-gray-700 text-base">Esta é sua dashboard personalizada. Use o menu ao lado para navegar entre as funcionalidades do sistema.</p>
    </div>
</div>
@endsection
