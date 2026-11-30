<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'OptiKOL - Torch KOL Decision Platform') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-[#f8fafc]">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
            <div class="text-center mb-6">
                <a href="/" wire:navigate class="inline-flex flex-col items-center gap-1">
                    <span class="tracking-tight text-slate-900 font-extrabold text-2xl">
                        Opti<span class="text-primary font-black">KOL</span>
                    </span>
                    <span class="text-[10px] font-mono uppercase tracking-widest text-slate-400">
                        Torch KOL Decision Platform
                    </span>
                </a>
            </div>

            <div class="w-full sm:max-w-md px-6 py-7 sm:px-8 bg-white border border-slate-200/80 shadow-xs rounded-2xl">
                {{ $slot }}
            </div>

            <div class="mt-6 text-center text-[11px] font-mono text-slate-400">
                <a href="/" wire:navigate class="hover:text-slate-600 transition-colors">&larr; Kembali ke Beranda</a>
            </div>
        </div>
    </body>
</html>
