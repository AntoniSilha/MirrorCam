<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#f9f9f9]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard Mitra - MirrorCam' }}</title>

    <x-favicon />

    <x-fonts.montserrat />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles

</head>
<body class="min-h-screen bg-[#f9f9f9] text-[#000000] antialiased">
    {{ $slot }}

    @livewireScripts
</body>
</html>
