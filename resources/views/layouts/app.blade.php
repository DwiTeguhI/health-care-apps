<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ getClinicName() }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            .sidebar-transition { transition: width 300ms cubic-bezier(.4, 0, .2, 1), transform 300ms cubic-bezier(.4, 0, .2, 1); }
        </style>
    </head>
    <body class="font-sans antialiased" x-data="{ onsidebar: false }" >
        <div class="w-full h-screen flex overflow-hidden">
            <x-sidebar />
            <main class="w-full flex flex-col bg-white overflow-hidden">
                <livewire:layout.header />
                <div class="flex-1 bg-blue-100/50 overflow-y-auto px-5 py-6">
                    {{ $slot }}
                </div>
            </main>
        </div>
        {{-- <div class="min-h-screen bg-gray-100">
            <livewire:layout.navigation />

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div> --}}
        <x-toast />
    </body>
</html>
