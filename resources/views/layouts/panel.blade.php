<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @php
            $pageTitle = trim($__env->yieldContent('title')) ?: config('app.name');
        @endphp

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $pageTitle }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="app-shell">
        @php
            $panelClass = trim($__env->yieldContent('panel_class')) ?: 'max-w-sm p-8';
        @endphp

        <main class="relative flex min-h-screen items-center justify-center px-6 py-6">
            <section class="app-panel {{ $panelClass }}">
                @yield('content')
            </section>
        </main>
    </body>
</html>
