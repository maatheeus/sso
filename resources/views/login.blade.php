@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="w-full max-w-md p-8 space-y-6 bg-white rounded shadow">
        <h2 class="text-2xl font-bold text-center">Login</h2>
        @if ($errors->any())
            <div class="mb-4 text-red-600">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="login" class="block text-sm font-medium">Usuário</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus class="mt-1 block w-full border-gray-300 rounded shadow-sm focus:ring focus:ring-blue-200">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium">Senha</label>
                <input id="password" name="password" type="password" required class="mt-1 block w-full border-gray-300 rounded shadow-sm focus:ring focus:ring-blue-200">
            </div>
            <div>
                <button type="submit" class="w-full py-2 px-4 bg-blue-600 text-white rounded hover:bg-blue-700">Entrar</button>
            </div>
        </form>
    </div>
</div>
@endsection

