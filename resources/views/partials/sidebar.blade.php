<nav class="flex flex-col h-full w-full text-[15px]">
    <div class="flex-1 flex flex-col gap-1">
        <a href="/home" class="flex items-center gap-2 px-3 py-2 rounded-md transition font-medium border-l-4 @if(request()->is('home')) bg-gray-100 text-gray-900 border-gray-400 shadow-inner @else border-transparent text-white hover:bg-gray-800 @endif">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>
        <a href="/usuarios" class="flex items-center gap-2 px-3 py-2 rounded-md transition font-medium border-l-4 @if(request()->is('usuarios*')) bg-gray-100 text-gray-900 border-gray-400 shadow-inner @else border-transparent text-white hover:bg-gray-800 @endif">
            <i class="fa-solid fa-users"></i> Usuários
        </a>
    </div>
    <div class="my-2 border-t border-gray-200"></div>
    <footer class="pt-3 text-xs text-gray-400 text-center">
        &copy; {{ date('Y') }} SSO
    </footer>
</nav>
