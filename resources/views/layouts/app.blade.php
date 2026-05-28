<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gradient-to-br from-gray-100 to-white min-h-screen">
    <div class="flex flex-col min-h-screen">
        @if(auth()->check())
            <!-- Header fixo -->
            <header class="fixed top-0 left-0 right-0 z-30 h-14 flex items-center justify-between bg-gradient-to-r from-gray-800 to-gray-600 text-white px-8 shadow-md">
                @include('partials.header')
            </header>
        @endif
        <div class="flex flex-1 @if(auth()->check()) pt-14 @endif">
            @if(auth()->check())
                <aside class="fixed top-14 left-0 h-[calc(100vh-3.5rem)] w-56 bg-gradient-to-b from-gray-900 to-gray-700 text-white flex flex-col py-6 px-2 shadow-md z-20">
                    @include('partials.sidebar')
                </aside>
            @endif
            <main class="flex-1 @if(auth()->check()) ml-56 @endif p-6 overflow-y-auto">
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
