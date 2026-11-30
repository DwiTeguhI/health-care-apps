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
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center py-12 sm:px-6 lg:px-8 bg-[#F8FAFC]">
            <div class="sm:mx-auto sm:w-full sm:max-w-md text-center" >
                <div class="inline-flex items-center justify-center p-3.5 bg-blue-600 rounded-2xl text-white mb-4" >
                    <a href="/" wire:navigate>
                        <x-icon name="stethoscope" class="size-8" />
                    </a>
                </div>
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight font-display" >{{ getClinicName() }}</h2>
                <p class="mt-1.5 text-xs text-slate-500 font-medium">
                    {{ getClinicSettings()->hero_subtitle }}
                </p>
            </div>

            <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
                {{ $slot }}
            </div>
        </div>
        <x-toast />
    </body>
</html>
