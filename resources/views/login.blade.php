@extends('layouts.app')

@section('content')
<div class="-m-4 flex min-h-screen flex-col items-center justify-center bg-[#d8d8d8] px-4 py-7 text-[#071a35] md:-m-6">
    <div class="w-full max-w-[500px] overflow-hidden rounded-sm bg-white shadow-[0_1px_4px_rgba(0,0,0,0.22)]">
        <div class="flex h-[116px] items-center justify-center border-b border-[#e4e4e4]">
            <div class="flex flex-col items-center justify-center gap-2 text-center">
                <img src="{{ asset('images/inforgeneses-logo.svg') }}" alt="Inforgeneses" class="h-auto w-[180px]">
                <span class="text-[25px] font-normal leading-none text-[#071a35]">SSO</span>
            </div>
        </div>

        <div class="px-8 pb-10 pt-8 sm:px-16">
            <h1 class="mb-5 text-center text-[25px] font-normal leading-8 text-[#071a35]">Administrador</h1>

            @if ($errors->any())
                <div class="mb-4 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="space-y-3">
                    <label for="login" class="sr-only">Login</label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        value="{{ old('login') }}"
                        required
                        autofocus
                        placeholder="Login:"
                        class="block h-[43px] w-full border border-[#d0d0d0] bg-white px-4 text-base text-[#071a35] placeholder:text-[#686868] focus:border-[#0b72ce] focus:outline-none focus:ring-1 focus:ring-[#0b72ce]"
                    >

                    <label for="password" class="sr-only">Senha</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        placeholder="Senha:"
                        class="block h-[43px] w-full border border-[#d0d0d0] bg-white px-4 text-base text-[#071a35] placeholder:text-[#686868] focus:border-[#0b72ce] focus:outline-none focus:ring-1 focus:ring-[#0b72ce]"
                    >
                </div>

                <div class="mt-3 flex items-center justify-between gap-4">
                    <a href="#" class="text-xs font-medium text-[#071a35] hover:underline">Esqueci a senha</a>
                    <button type="submit" class="h-[43px] min-w-[114px] rounded-[3px] bg-[#006dcc] px-8 text-sm font-bold text-white transition hover:bg-[#005fb3] focus:outline-none focus:ring-2 focus:ring-[#006dcc]/30">
                        ENTRAR
                    </button>
                </div>
            </form>
        </div>

        <div class="flex min-h-[67px] items-center justify-between gap-4 bg-[#333a41] px-8 text-white sm:px-16">
            <div class="flex items-center gap-3 text-sm font-semibold">
                <i class="fa-solid fa-lock text-2xl"></i>
                <span>Ambiente seguro</span>
            </div>
            <div class="rounded-sm bg-white px-2 py-1">
                <img src="{{ asset('images/inforgeneses-logo.svg') }}" alt="Inforgeneses" class="h-auto w-[120px]">
            </div>
        </div>
    </div>

    <p class="mt-7 text-center text-sm text-[#071a35]">
        Todos os Direitos Reservados © Inforgeneses {{ now()->year }}
    </p>
</div>
@endsection
