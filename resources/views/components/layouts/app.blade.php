<!DOCTYPE html>
<html lang="id" class="h-full bg-zinc-100 text-zinc-900 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'CopyHub - Sistem Antrean Fotokopi Zero-Friction' }}</title>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full flex flex-col justify-between font-sans">

    {{-- Top Utility Bar --}}
    <header class="border-b border-zinc-200 bg-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="flex items-center space-x-2">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-zinc-900 text-white font-bold text-sm tracking-wider">CH</span>
                    <span class="text-xl font-bold tracking-tight text-zinc-900">CopyHub</span>
                </a>
                <span class="hidden sm:inline-block text-xs font-medium text-zinc-500 bg-zinc-100 px-2 py-0.5 rounded border border-zinc-200">
                    Zero-Friction Engine
                </span>
            </div>

            <nav class="flex items-center space-x-3 text-sm font-medium">
                <a href="{{ route('queue.entry') }}" class="px-3 py-1.5 text-zinc-700 hover:text-zinc-900 hover:bg-zinc-100 rounded-md transition-colors">
                    Antrean Publik
                </a>
                <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 bg-zinc-900 text-white rounded-md hover:bg-zinc-800 transition-colors">
                    Dasbor Pemilik
                </a>
            </nav>
        </div>
    </header>

    {{-- Main Body View --}}
    <main class="flex-grow">
        {{ $slot }}
    </main>

    {{-- Minimal Clean Footer --}}
    <footer class="border-t border-zinc-200 bg-white py-4 text-center text-xs text-zinc-500">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                &copy; {{ date('Y') }} CopyHub Core Orchestrator &middot; Laravel 13, Livewire 3 &amp; SQLite WAL.
            </div>
            <div class="text-zinc-400">
                Ponytail Minimalist Architecture
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
