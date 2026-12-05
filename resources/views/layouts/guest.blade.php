<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Inventory Management System') }}</title>
        <link rel="icon" type="image/png" href="{{ asset(optional($settings)->site_logo ?: 'uploads/logo.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        
        <style>
            body {
                font-family: 'Inter', sans-serif;
            }
        </style>
    </head>
    <body class="min-h-screen bg-slate-50 antialiased text-slate-900">
        <main class="flex min-h-screen items-center justify-center px-4 py-8 sm:px-6">
            <section class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white px-7 py-7 shadow-[0_8px_30px_-14px_rgba(15,23,42,0.18)] sm:px-8 sm:py-8">
                @if (isset($heading))
                    <header class="mb-6 text-center">
                        {{ $heading }}
                    </header>
                @endif

                    {{ $slot }}
            </section>
        </main>
    </body>
</html>