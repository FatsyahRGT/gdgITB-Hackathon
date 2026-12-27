<!DOCTYPE html>
<html lang="id" class="h-full bg-zinc-100 text-zinc-900 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'CopyHub - Sistem Antrean Fotokopi' }}</title>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full flex flex-col justify-between font-sans bg-zinc-100 text-zinc-900">

    {{-- Header Aplikasi Bersih & Terstruktur --}}
    <header class="bg-white border-b border-zinc-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="flex items-center space-x-2 text-zinc-900 hover:text-zinc-700">
                    <span class="w-8 h-8 rounded bg-zinc-900 text-white flex items-center justify-center text-sm font-bold shadow-xs">
                        <i class="bi bi-printer"></i>
                    </span>
                    <span class="font-bold text-base tracking-tight">CopyHub</span>
                </a>
                <span class="text-zinc-300">/</span>
                <span class="text-xs text-zinc-500 hidden sm:inline-block font-medium">Sistem Operasional Fotokopi</span>
            </div>

            <nav class="flex items-center space-x-2 text-xs sm:text-sm font-medium">
                <a 
                    href="{{ route('queue.entry') }}" 
                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 text-zinc-700 hover:text-zinc-900 hover:bg-zinc-100 rounded border border-zinc-200 transition-colors">
                    <i class="bi bi-qr-code text-zinc-500"></i>
                    <span>Antrean Mandiri</span>
                </a>
                <a 
                    href="{{ route('admin.dashboard') }}" 
                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-zinc-900 hover:bg-zinc-800 text-white rounded transition-colors shadow-xs">
                    <i class="bi bi-sliders2-vertical text-zinc-300"></i>
                    <span>Dasbor Kasir</span>
                </a>
            </nav>
        </div>
    </header>

    {{-- Area Konten Utama --}}
    <main class="flex-grow">
        {{ $slot }}
    </main>

    {{-- Footer Standar Sistem --}}
    <footer class="border-t border-zinc-200 bg-white py-4 text-xs text-zinc-500">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex items-center space-x-2">
                <span class="font-semibold text-zinc-700">CopyHub</span>
                <span>&middot;</span>
                <span>Laravel 13, Livewire 3, SQLite</span>
            </div>
            <div class="text-zinc-400">
                Pencatatan Antrean &amp; Mutasi Bahan Baku Otomatis
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
