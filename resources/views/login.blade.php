@extends('layouts.app')

@section('content')
<div class="flex items-center justify-center min-h-[80vh]">
    <div class="w-full max-w-md bg-white rounded-lg shadow p-8 flex flex-col gap-6 border border-gray-200">
        <div class="flex flex-col items-center gap-2">
            <i class="fa-solid fa-layer-group text-4xl text-gray-400"></i>
            <h2 class="text-2xl font-bold text-gray-800">Login</h2>
        </div>
        @if ($errors->any())
            <div class="mb-2 text-red-600">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
            @csrf
            <div>
                <label for="login" class="block text-sm font-medium text-gray-700">Usuário</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Senha</label>
                <input id="password" name="password" type="password" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-200 focus:border-blue-400 px-3 py-2 text-base">
            </div>
            <div>
                <button type="submit" class="w-full py-2 px-4 bg-blue-600 text-white rounded-md font-semibold hover:bg-blue-700 transition">Entrar</button>
            </div>
        </form>
    </div>
</div>
@endsection
