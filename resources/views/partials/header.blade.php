<div class="flex items-center justify-between w-full text-base">
    <div class="flex items-center gap-2 text-lg font-semibold">
        <i class="fa-solid fa-layer-group text-gray-300"></i>
        SSO Moderno
    </div>
    <div class="flex items-center gap-3">
        @if(auth()->check())
            <span class="font-medium"><i class="fa-solid fa-user-circle mr-1"></i>{{ auth()->user()->name ?? auth()->user()->login }}</span>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="bg-white/10 hover:bg-white/20 px-3 py-1 rounded flex items-center gap-1 text-sm">
                <i class="fa-solid fa-right-from-bracket"></i> Sair
            </button>
        </form>
    </div>
</div>
