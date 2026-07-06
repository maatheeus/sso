<div class="flex items-center justify-between w-full text-base">
    <div class="flex items-center gap-3 text-lg font-semibold">
        @if(auth()->check())
            <button id="mobile-sidebar-open" type="button" class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-full text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30" aria-label="Abrir menu">
                <i class="fa-solid fa-bars"></i>
            </button>
        @endif
        <img src="{{ asset('images/inforgeneses-logo.svg') }}" alt="Inforgeneses" class="h-8 w-auto brightness-0 invert">
        <span class="text-gray-300">|</span>
        <span>Centraliza</span>
    </div>
    <div class="flex items-center gap-3">
        @if(auth()->check())
            <span class="hidden sm:inline font-medium"><i class="fa-solid fa-user-circle mr-1"></i>{{ auth()->user()->name ?? auth()->user()->login }}</span>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="bg-white/10 hover:bg-white/20 px-3 py-1 rounded flex items-center gap-1 text-sm">
                <i class="fa-solid fa-right-from-bracket"></i> Sair
            </button>
        </form>
    </div>
</div>
