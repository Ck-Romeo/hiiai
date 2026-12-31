<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{ dark: @js($darkMode ?? false) }"
      @theme-toggled.window="dark = $event.detail.dark"
      :class="dark ? 'dark' : ''">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Vanguard | Command Dashboard' }}</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    {{-- Markdown Js CDN --}}
    {{-- <script src="https://cdn.jsdelivr.net/npm/marked/markdown.min.js"></script> --}}
   
    {{-- DOMPurify CDN --}}
    {{-- <script src="https://cdn.jsdelivr.net/npm/dompurify@3.5.2/dist/purify.min.js"></script> --}}
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen w-screen overflow-hidden bg-slate-50 font-sans text-slate-800 antialiased select-none dark:bg-slate-950 dark:text-slate-100 sm:select-auto">
    {{ $slot }}

<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify/dist/purify.min.js"></script>

@include('components.vanguard.chat-stream-assets')

</body>
</html>
