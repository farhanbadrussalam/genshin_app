<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="description" content="Akasha Hub — Genshin Impact Companion, Inventory Tracker & Interactive Map">
        <meta name="theme-color" content="#0d111d">

        <title>{{ isset($title) ? $title . ' — ' . config('app.name', 'Akasha Hub') : config('app.name', 'Akasha Hub') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/akasha-hub-icon.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/akasha-hub-icon.svg') }}">
        <link rel="manifest" href="{{ asset('site.webmanifest') }}">

        <!-- Bootstrap CSS -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
        <!-- Bootstrap Icons -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <!-- Select2 -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" integrity="sha512-nMNlpuaDPrqlEls3IX/Q56H36qvBASwb3ipuo3MxeWbsQB1881ox0cRv7UPTgBlriqoynt35KjEwgGUeUXIPnw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        <!-- Vite (CSS + JS) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <!-- Genshin Shared Cards & Catalog CSS -->
        <link rel="stylesheet" href="{{ asset('css/genshin-cards.css') }}">

        <!-- jQuery (sebelum Vite supaya tersedia saat modul dimuat) -->
        <script src="https://code.jquery.com/jquery-3.6.3.min.js"></script>
        <!-- SweetAlert2 -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <!-- Select2 JS -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js" integrity="sha512-2ImtlRlf2VVmiGZsjm9bEyhjGW4dU7B6TNwh/hx/iSByxNENtj3WVE6o/9Lj4TJeVXPi4bnOIMXFIJJAeufa0A==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <!-- Global API URL & helpers -->
        <script src="{{ asset('script.js') }}"></script>
        <link rel="stylesheet" href="{{ asset('css/genshin-global.css') }}">
        @stack('styles')
    </head>
    <body>
        @yield('content')
    </body>
    @stack('scripts')
</html>
