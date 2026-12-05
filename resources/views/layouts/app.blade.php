<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Panel' }} · {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-page">
    <div x-data="{ menu: false }" class="min-h-screen lg:flex">
        <div x-show="menu" x-cloak @click="menu = false"
             class="fixed inset-0 z-30 bg-navy-950/60 backdrop-blur-sm lg:hidden"></div>

        <aside x-bind:class="menu ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-40 w-[260px] transform bg-navy-900 transition-transform duration-200 lg:static lg:translate-x-0">
            @include('partials.sidebar')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            @include('partials.topbar', ['title' => $title ?? 'Panel', 'subtitle' => $subtitle ?? null])

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
