<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'MirrorCam') }}</title>
    <x-favicon />
    <x-fonts.montserrat />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="font-sans text-gray-900 antialiased bg-gray-50">

    <div class="flex min-h-screen w-full flex-col">
        <x-navigation.topbar />

        <main class="flex w-full flex-1 flex-col items-center px-4 py-6 sm:px-6 sm:py-10">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>

</html>
