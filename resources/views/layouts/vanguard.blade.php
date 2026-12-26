<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{ dark: @js($darkMode ?? false) }"
      @theme-toggled.window="dark = $event.detail.dark"
      :class="dark ? 'dark' : ''">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Vanguard | Command Dashboard' }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen w-screen overflow-hidden bg-slate-50 font-sans text-slate-800 antialiased select-none dark:bg-slate-950 dark:text-slate-100 sm:select-auto">
    {{ $slot }}
</body>
</html>
