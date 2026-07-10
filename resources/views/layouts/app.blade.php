<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centraliza | Inforgeneses</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('images/favicon.svg') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="font-sans antialiased bg-gradient-to-br from-gray-100 to-white min-h-screen">
    <div class="flex flex-col min-h-screen">
        @if(auth()->check())
            <!-- Header fixo -->
            <header class="fixed top-0 left-0 right-0 z-30 h-14 flex items-center justify-between bg-[#273F5B] text-white px-4 md:px-8 shadow-md">
                @include('partials.header')
            </header>
        @endif
        <div class="flex flex-1 @if(auth()->check()) pt-14 @endif">
            @if(auth()->check())
                <div id="sidebar-scrim" class="fixed inset-0 z-30 hidden bg-black/40 opacity-0 transition-opacity duration-200 md:hidden"></div>
                <aside id="app-sidebar" class="fixed top-0 md:top-14 left-0 h-screen md:h-[calc(100vh-3.5rem)] w-80 max-w-[85vw] bg-[#FFFBFE] md:bg-[#273F5B] text-[#1D1B20] md:text-white flex flex-col py-6 px-3 md:px-2 shadow-2xl md:shadow-md z-40 md:z-20 rounded-r-3xl md:rounded-none -translate-x-full md:translate-x-0 transition-transform md:transition-all duration-200">
                    <button id="sidebar-toggle" type="button" class="hidden md:flex absolute top-4 -right-3 h-7 w-7 rounded-full bg-[#1E3147] border border-white/30 text-white shadow items-center justify-center hover:bg-[#172638] transition" aria-label="Recolher menu" aria-expanded="true">
                        <i id="sidebar-toggle-icon" class="fa-solid fa-chevron-left text-xs transition-transform duration-200"></i>
                    </button>
                    @include('partials.sidebar')
                </aside>
            @endif
            <main id="app-main" class="flex-1 p-4 md:p-6 overflow-y-auto transition-all duration-200">
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
    @if(auth()->check())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const sidebar = document.getElementById('app-sidebar');
                const main = document.getElementById('app-main');
                const toggle = document.getElementById('sidebar-toggle');
                const icon = document.getElementById('sidebar-toggle-icon');
                const mobileOpen = document.getElementById('mobile-sidebar-open');
                const mobileClose = document.getElementById('mobile-sidebar-close');
                const scrim = document.getElementById('sidebar-scrim');
                const labels = document.querySelectorAll('[data-sidebar-label]');
                const footerItems = document.querySelectorAll('[data-sidebar-footer]');
                const links = document.querySelectorAll('[data-sidebar-link]');
                const informativesToggles = document.querySelectorAll('[data-informatives-toggle], [data-informatives-toggle-icon]');
                const informativesToggle = document.querySelector('[data-informatives-toggle]');
                const informativesToggleIcon = document.querySelector('[data-informatives-toggle-icon]');
                const informativesSubmenu = document.querySelector('[data-informatives-submenu]');
                const informativesChevron = document.querySelector('[data-informatives-chevron]');
                const storageKey = 'sso.sidebar.collapsed';
                const desktopQuery = window.matchMedia('(min-width: 768px)');

                function setInformativesOpen(open) {
                    if (!informativesToggle || !informativesSubmenu || !informativesChevron) {
                        return;
                    }
                    informativesSubmenu.classList.toggle('hidden', !open);
                    informativesChevron.classList.toggle('rotate-180', open);
                    informativesToggles.forEach(function (toggleControl) {
                        toggleControl.setAttribute('aria-expanded', open ? 'true' : 'false');
                    });
                }

                function setMobileOpen(open) {
                    sidebar.classList.toggle('-translate-x-full', !open);
                    sidebar.classList.toggle('translate-x-0', open);
                    scrim.classList.toggle('hidden', !open);
                    requestAnimationFrame(function () {
                        scrim.classList.toggle('opacity-0', !open);
                        scrim.classList.toggle('opacity-100', open);
                    });
                    document.body.classList.toggle('overflow-hidden', open);
                }

                function setCollapsed(collapsed) {
                    if (!desktopQuery.matches) {
                        return;
                    }
                    sidebar.style.width = collapsed ? '4rem' : '14rem';
                    main.style.marginLeft = collapsed ? '4rem' : '14rem';
                    sidebar.classList.toggle('w-56', !collapsed);
                    sidebar.classList.toggle('w-16', collapsed);
                    main.classList.toggle('ml-56', !collapsed);
                    main.classList.toggle('ml-16', collapsed);
                    icon.classList.toggle('fa-chevron-left', !collapsed);
                    icon.classList.toggle('fa-chevron-right', collapsed);
                    toggle.setAttribute('aria-label', collapsed ? 'Abrir menu' : 'Recolher menu');
                    toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');

                    labels.forEach(function (label) {
                        label.classList.toggle('hidden', collapsed);
                    });
                    links.forEach(function (link) {
                        link.classList.toggle('justify-center', collapsed);
                        link.classList.toggle('px-3', !collapsed);
                        link.classList.toggle('px-0', collapsed);
                    });
                    footerItems.forEach(function (item) {
                        item.classList.toggle('hidden', collapsed);
                    });
                    if (informativesToggleIcon && informativesSubmenu) {
                        informativesToggleIcon.classList.toggle('hidden', collapsed);
                        informativesToggleIcon.classList.toggle('inline-flex', !collapsed);
                        informativesSubmenu.classList.toggle('hidden', collapsed || informativesToggle.getAttribute('aria-expanded') !== 'true');
                    }
                    localStorage.setItem(storageKey, collapsed ? '1' : '0');
                }

                function applyResponsiveState() {
                    if (desktopQuery.matches) {
                        setMobileOpen(false);
                        sidebar.classList.remove('-translate-x-full');
                        sidebar.classList.add('translate-x-0');
                        setCollapsed(localStorage.getItem(storageKey) === '1');
                        return;
                    }

                    sidebar.style.width = '';
                    main.style.marginLeft = '';
                    sidebar.classList.remove('w-16');
                    sidebar.classList.add('w-80');
                    main.classList.remove('ml-16', 'ml-56');
                    icon.classList.remove('fa-chevron-right');
                    icon.classList.add('fa-chevron-left');
                    labels.forEach(function (label) {
                        label.classList.remove('hidden');
                    });
                    links.forEach(function (link) {
                        link.classList.remove('justify-center', 'px-0');
                        link.classList.add('px-3');
                    });
                    footerItems.forEach(function (item) {
                        item.classList.remove('hidden');
                    });
                    if (informativesToggleIcon) {
                        informativesToggleIcon.classList.remove('hidden');
                        informativesToggleIcon.classList.add('inline-flex');
                    }
                    if (informativesSubmenu) {
                        informativesSubmenu.classList.toggle('hidden', informativesToggle && informativesToggle.getAttribute('aria-expanded') !== 'true');
                    }
                    setMobileOpen(false);
                }

                applyResponsiveState();
                informativesToggles.forEach(function (toggleControl) {
                    toggleControl.addEventListener('click', function () {
                        setInformativesOpen(informativesToggle.getAttribute('aria-expanded') !== 'true');
                    });
                });
                toggle.addEventListener('click', function () {
                    setCollapsed(!sidebar.classList.contains('w-16'));
                });
                mobileOpen.addEventListener('click', function () {
                    setMobileOpen(true);
                });
                mobileClose.addEventListener('click', function () {
                    setMobileOpen(false);
                });
                scrim.addEventListener('click', function () {
                    setMobileOpen(false);
                });
                links.forEach(function (link) {
                    link.addEventListener('click', function () {
                        if (!desktopQuery.matches) {
                            setMobileOpen(false);
                        }
                    });
                });
                desktopQuery.addEventListener('change', applyResponsiveState);
            });
        </script>
    @endif
</body>
</html>
