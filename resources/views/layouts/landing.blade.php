<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#f9f9f9] scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'MirrorCam — Sewa Kamera, Lensa & Studio Lintas Tenant')</title>
    <meta name="description" content="Platform sewa kamera, lensa cinema, lighting, audio & studio lintas tenant terpercaya di Indonesia dengan verifikasi keamanan terpadu.">

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">

    <!-- Montserrat Font Family (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600;1,700&display=swap" rel="stylesheet">

    <x-fonts.montserrat />

    <!-- Styles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js for lightweight client interactivity (tabs, accordion, modal) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        html, body, h1, h2, h3, h4, h5, h6, p, span, a, button, input, select, textarea {
            font-family: 'Montserrat', sans-serif !important;
        }
        body {
            background-color: #f9f9f9;
            color: #000000;
        }
        /* Strict MirrorCam border radius 4px */
        .rounded-mc,
        .rounded-[4px] {
            border-radius: 4px !important;
        }
        input, select, textarea, button {
            border-radius: 4px;
        }

        /* MirrorCam High-Contrast Micro-Interactions & Hover Rules */
        .group:hover .category-icon-box {
            background-color: #000000 !important;
            color: #ffffff !important;
        }
        .group:hover .category-icon-box svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }
        .group:hover .category-icon-box svg path,
        .group:hover .category-icon-box svg rect,
        .group:hover .category-icon-box svg circle,
        .group:hover .category-icon-box svg line {
            stroke: #ffffff !important;
        }
        .group:hover .category-icon-box svg [fill="currentColor"] {
            fill: #ffffff !important;
        }
        .group:hover .group-hover\:bg-\[\#000000\] {
            background-color: #000000 !important;
        }
        .group:hover .group-hover\:text-\[\#ffffff\],
        .group:hover svg.group-hover\:text-\[\#ffffff\],
        .group:hover .group-hover\:text-\[\#ffffff\] svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }
        .group:hover .group-hover\:text-\[\#ffffff\] [fill="currentColor"],
        .group:hover svg.group-hover\:text-\[\#ffffff\] [fill="currentColor"] {
            fill: #ffffff !important;
        }
    </style>
</head>
<body class="min-h-screen bg-[#f9f9f9] text-[#000000] antialiased flex flex-col font-sans selection:bg-[#000000] selection:text-[#ffffff]">
    <!-- Top Header / Navbar -->
    <x-public.navbar :user="$user ?? null" />

    <!-- Main Content Area -->
    <main class="flex-1 w-full">
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    <!-- Footer Component -->
    <x-public.footer />
</body>
</html>
