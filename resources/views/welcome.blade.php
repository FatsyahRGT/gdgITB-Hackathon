<x-layouts.app>
    <div class="py-10 px-4 sm:px-6 max-w-5xl mx-auto space-y-8">
        
        {{-- Header Portal --}}
        <div class="border-b border-zinc-200 pb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-semibold tracking-wider uppercase text-zinc-500 block mb-1">
                    Portal Operasional Gerai
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-900">
                    Sistem Antrean &amp; Manajemen Stok Fotokopi
                </h1>
                <p class="text-sm text-zinc-600 mt-1 max-w-2xl leading-relaxed">
                    Sistem pemesanan cetak mandiri untuk warga serta dasbor pengawasan antrean dan mutasi stok kertas untuk operator fotokopi.
                </p>
            </div>
            <div class="flex items-center space-x-2 text-xs text-zinc-500 bg-white border border-zinc-200 px-3 py-1.5 rounded self-start md:self-auto">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="font-medium text-zinc-700">Layanan Aktif</span>
            </div>
        </div>

        {{-- Dua Jalur Pintu Masuk Utama --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            {{-- Kartu Pelanggan Publik --}}
            <div class="bg-white border border-zinc-200 rounded-lg p-6 flex flex-col justify-between space-y-6 hover:border-zinc-300 transition-colors shadow-xs">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="w-10 h-10 rounded bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-800 text-lg">
                            <i class="bi bi-qr-code-scan"></i>
                        </span>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-600 bg-zinc-100 px-2 py-0.5 rounded">
                            Sisi Pelanggan
                        </span>
                    </div>

                    <div>
                        <h2 class="text-lg font-bold text-zinc-900">
                            Antrean Mandiri Pelanggan
                        </h2>
                        <p class="text-xs text-zinc-600 mt-1 leading-relaxed">
                            Simulasi pelanggan yang memindai stiker QR code di gerai. Pelanggan memesan tanpa registrasi akun atau instalasi aplikasi.
                        </p>
                    </div>

                    <div class="bg-zinc-50 border border-zinc-200 rounded p-3.5 space-y-2 text-xs text-zinc-700">
                        <div class="flex items-center space-x-2">
                            <i class="bi bi-shield-check text-zinc-500"></i>
                            <span>Akses formulir terproteksi tanda tangan URL temporer.</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="bi bi-file-earmark-text text-zinc-500"></i>
                            <span>Pilih jenis kertas (HVS, Folio, Cover) dan jumlah lembar.</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="bi bi-ticket-perforated text-zinc-500"></i>
                            <span>Dapatkan nomor antrean seketika &amp; stok terpotong otomatis.</span>
                        </div>
                    </div>
                </div>

                <div>
                    <a 
                        href="{{ $signedUrl }}" 
                        class="w-full inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-zinc-900 hover:bg-zinc-800 text-white text-xs sm:text-sm font-medium rounded transition-colors shadow-xs">
                        <span>Buka Formulir Antrean Warga</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            {{-- Kartu Dasbor Pengelola / Kasir --}}
            <div class="bg-white border border-zinc-200 rounded-lg p-6 flex flex-col justify-between space-y-6 hover:border-zinc-300 transition-colors shadow-xs">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="w-10 h-10 rounded bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-800 text-lg">
                            <i class="bi bi-display"></i>
                        </span>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-600 bg-zinc-100 px-2 py-0.5 rounded">
                            Sisi Pengelola
                        </span>
                    </div>

                    <div>
                        <h2 class="text-lg font-bold text-zinc-900">
                            Dasbor Operator &amp; Kasir
                        </h2>
                        <p class="text-xs text-zinc-600 mt-1 leading-relaxed">
                            Pusat kendali operator untuk memantau antrean masuk real-time, menyelesaikan pesanan, dan mengelola stok kertas fisik.
                        </p>
                    </div>

                    <div class="bg-zinc-50 border border-zinc-200 rounded p-3.5 space-y-2 text-xs text-zinc-700">
                        <div class="flex items-center space-x-2">
                            <i class="bi bi-arrow-repeat text-zinc-500"></i>
                            <span>Daftar antrean diperbarui otomatis tanpa reload halaman.</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="bi bi-exclamation-triangle text-zinc-500"></i>
                            <span>Peringatan dini saat stok bahan baku mencapai batas kritis.</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="bi bi-journal-text text-zinc-500"></i>
                            <span>Pencatatan mutasi bahan baku (ledger) transparan dan akurat.</span>
                        </div>
                    </div>
                </div>

                <div>
                    <a 
                        href="{{ route('admin.dashboard') }}" 
                        class="w-full inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-white hover:bg-zinc-50 text-zinc-800 border border-zinc-300 text-xs sm:text-sm font-medium rounded transition-colors shadow-xs">
                        <span>Buka Dasbor Kasir &amp; Inventaris</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

        </div>

        {{-- Ringkasan Prinsip & Spesifikasi Teknis --}}
        <div class="bg-white border border-zinc-200 rounded-lg p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-zinc-100 pb-2.5">
                <div class="flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-zinc-800">
                    <i class="bi bi-cpu text-zinc-500"></i>
                    <span>Prinsip Keandalan Sistem CopyHub</span>
                </div>
                <span class="text-[11px] font-mono text-zinc-500">ACID SQLite &middot; Livewire 3 &middot; Zero-Friction</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                <div class="p-3 bg-zinc-50 border border-zinc-200 rounded">
                    <div class="font-semibold text-zinc-900 flex items-center space-x-1.5 mb-1">
                        <i class="bi bi-lock text-zinc-600"></i>
                        <span>Signed URL</span>
                    </div>
                    <p class="text-zinc-600 leading-normal">
                        Token URL terverifikasi dengan masa berlaku 30 menit mencegah spam formulir publik.
                    </p>
                </div>

                <div class="p-3 bg-zinc-50 border border-zinc-200 rounded">
                    <div class="font-semibold text-zinc-900 flex items-center space-x-1.5 mb-1">
                        <i class="bi bi-database-check text-zinc-600"></i>
                        <span>Transaksi Atomik</span>
                    </div>
                    <p class="text-zinc-600 leading-normal">
                        Mutasi antrean dan pengurangan stok terkunci dalam satu transaksi database tunggal.
                    </p>
                </div>

                <div class="p-3 bg-zinc-50 border border-zinc-200 rounded">
                    <div class="font-semibold text-zinc-900 flex items-center space-x-1.5 mb-1">
                        <i class="bi bi-shield-exclamation text-zinc-600"></i>
                        <span>Resilience Alert</span>
                    </div>
                    <p class="text-zinc-600 leading-normal">
                        Deteksi dini kondisi kritis saat sisa bahan baku berada di bawah ambang batas minimal.
                    </p>
                </div>

                <div class="p-3 bg-zinc-50 border border-zinc-200 rounded">
                    <div class="font-semibold text-zinc-900 flex items-center space-x-1.5 mb-1">
                        <i class="bi bi-journal-check text-zinc-600"></i>
                        <span>Ledger Mutasi</span>
                    </div>
                    <p class="text-zinc-600 leading-normal">
                        Seluruh aktivitas keluar-masuk kertas tercatat dalam buku besar audit yang tidak dapat dimanipulasi.
                    </p>
                </div>
            </div>
        </div>

    </div>
</x-layouts.app>
