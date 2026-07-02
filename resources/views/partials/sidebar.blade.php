<nav class="flex flex-col h-full w-full text-[15px]">
    <div data-sidebar-mobile-header class="md:hidden mb-4 px-3 pb-4 border-b border-[#E7E0EC]">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-[#1D1B20]">Menu</p>
                <p class="mt-1 text-xs text-[#79747E]">SSO | Inforgeneses</p>
            </div>
            <button id="mobile-sidebar-close" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-[#273F5B] transition hover:bg-[#EADDFF]" aria-label="Fechar menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>
    <div class="flex-1 flex flex-col gap-1">
        <a href="/home" data-sidebar-link class="flex items-center gap-3 px-3 py-3 md:py-2 rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('home')) bg-[#EADDFF] text-[#273F5B] md:bg-gray-100 md:text-gray-900 md:border-gray-400 md:shadow-inner @else border-transparent text-[#1D1B20] md:text-white hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
            <i class="fa-solid fa-house"></i> <span data-sidebar-label>Dashboard</span>
        </a>
        @can('users.view')
        <a href="{{ route('users.index') }}" data-sidebar-link class="flex items-center gap-3 px-3 py-3 md:py-2 rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('users*')) bg-[#EADDFF] text-[#273F5B] md:bg-gray-100 md:text-gray-900 md:border-gray-400 md:shadow-inner @else border-transparent text-[#1D1B20] md:text-white hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
            <i class="fa-solid fa-users"></i> <span data-sidebar-label>Usuários</span>
        </a>
        @endcan
        @can('clients.view')
        <a href="{{ route('clients.index') }}" data-sidebar-link class="flex items-center gap-3 px-3 py-3 md:py-2 rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('clients*')) bg-[#EADDFF] text-[#273F5B] md:bg-gray-100 md:text-gray-900 md:border-gray-400 md:shadow-inner @else border-transparent text-[#1D1B20] md:text-white hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
            <i class="fa-solid fa-building"></i> <span data-sidebar-label>Clientes</span>
        </a>
        @endcan
        @canany(['informatives.view', 'informative-types.view'])
        @php
            $informativeMenuOpen = request()->is('informatives*') || request()->is('informative-types*');
        @endphp
        <div class="flex items-center gap-1 rounded-full md:rounded-md border-l-0 md:border-l-4 transition @if($informativeMenuOpen) bg-[#EADDFF] text-[#273F5B] md:bg-gray-100 md:text-gray-900 md:border-gray-400 md:shadow-inner @else border-transparent text-[#1D1B20] md:text-white hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
            <button type="button" data-informatives-toggle class="flex min-w-0 flex-1 items-center gap-3 px-3 py-3 md:py-2 rounded-full md:rounded-md transition text-left font-medium" aria-expanded="{{ $informativeMenuOpen ? 'true' : 'false' }}">
                <i class="fa-solid fa-newspaper"></i> <span data-sidebar-label>Informativos</span>
            </button>
            <button type="button" data-informatives-toggle-icon class="mr-2 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition hover:bg-black/5 md:hover:bg-white/20" aria-label="Abrir submenu de informativos" aria-expanded="{{ $informativeMenuOpen ? 'true' : 'false' }}">
                <i data-informatives-chevron class="fa-solid fa-chevron-down text-xs transition-transform @if($informativeMenuOpen) rotate-180 @endif"></i>
            </button>
        </div>
        <div data-informatives-submenu class="@unless($informativeMenuOpen) hidden @endunless flex flex-col gap-1">
            @can('informatives.view')
            <a href="{{ route('informatives.index') }}" data-sidebar-link class="ml-8 flex items-center gap-3 px-3 py-2 text-sm rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('informatives*')) bg-[#EADDFF] text-[#273F5B] md:bg-white/15 md:text-white md:border-white/40 @else border-transparent text-[#49454F] md:text-white/80 hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
                <i class="fa-solid fa-list text-xs"></i> <span data-sidebar-label>Informativos</span>
            </a>
            @endcan
            @can('informative-types.view')
            <a href="{{ route('informative-types.index') }}" data-sidebar-link class="ml-8 flex items-center gap-3 px-3 py-2 text-sm rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('informative-types*')) bg-[#EADDFF] text-[#273F5B] md:bg-white/15 md:text-white md:border-white/40 @else border-transparent text-[#49454F] md:text-white/80 hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
                <i class="fa-solid fa-tags text-xs"></i> <span data-sidebar-label>Tipos de Informativo</span>
            </a>
            @endcan
        </div>
        @endcanany
        @can('faqs.view')
        <a href="{{ route('faqs.index') }}" data-sidebar-link class="flex items-center gap-3 px-3 py-3 md:py-2 rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('faqs*')) bg-[#EADDFF] text-[#273F5B] md:bg-gray-100 md:text-gray-900 md:border-gray-400 md:shadow-inner @else border-transparent text-[#1D1B20] md:text-white hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
            <i class="fa-solid fa-circle-question"></i> <span data-sidebar-label>FAQ</span>
        </a>
        @endcan
        @can('permissions.manage')
        <a href="{{ route('permissions.index') }}" data-sidebar-link class="flex items-center gap-3 px-3 py-3 md:py-2 rounded-full md:rounded-md transition font-medium border-l-0 md:border-l-4 @if(request()->is('permissions*')) bg-[#EADDFF] text-[#273F5B] md:bg-gray-100 md:text-gray-900 md:border-gray-400 md:shadow-inner @else border-transparent text-[#1D1B20] md:text-white hover:bg-[#F7F2FA] md:hover:bg-gray-800 @endif">
            <i class="fa-solid fa-shield-halved"></i> <span data-sidebar-label>Permissões</span>
        </a>
        @endcan
    </div>
    <div data-sidebar-footer class="my-2 border-t border-[#E7E0EC] md:border-gray-200"></div>
    <footer data-sidebar-footer class="pt-3 text-xs text-[#49454F] md:text-white text-center">
        &copy; {{ date('Y') }} INFORGENESES
    </footer>
</nav>
