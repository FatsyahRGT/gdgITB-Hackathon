<div class="py-8 sm:py-12 px-4 sm:px-6">
    <div class="max-w-lg mx-auto">

        @if ($isSubmitted && $submittedOrder)
            {{-- Layar Tiket Tanda Terima Antrean Digital --}}
            <div class="bg-white border border-zinc-200 rounded-lg shadow-xs overflow-hidden">
                <div class="p-6 bg-zinc-50 border-b border-zinc-200 text-center space-y-2">
                    <div class="w-10 h-10 rounded-full bg-zinc-200 text-zinc-700 flex items-center justify-center mx-auto text-base">
                        <i class="bi bi-receipt"></i>
                    </div>

                    <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500">
                        Tanda Terima Antrean
                    </div>

                    <div class="text-3xl sm:text-4xl font-mono font-bold text-zinc-900 tracking-tight">
                        {{ $submittedOrder->order_code }}
                    </div>

                    <p class="text-xs text-zinc-500 max-w-xs mx-auto">
                        Simpan nomor antrean ini. Berikan kepada kasir/operator fotokopi saat dipanggil.
                    </p>
                </div>

                {{-- Detail Transaksi Kasir --}}
                <div class="p-6 space-y-4 text-xs sm:text-sm">
                    <div class="divide-y divide-zinc-200 border-y border-zinc-200">
                        <div class="flex justify-between items-center py-2.5">
                            <span class="text-zinc-500 flex items-center space-x-1.5">
                                <i class="bi bi-person text-zinc-400"></i>
                                <span>Nama Pelanggan</span>
                            </span>
                            <span class="font-semibold text-zinc-900">{{ $submittedOrder->customer_name }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2.5">
                            <span class="text-zinc-500 flex items-center space-x-1.5">
                                <i class="bi bi-file-earmark-text text-zinc-400"></i>
                                <span>Pilihan Kertas</span>
                            </span>
                            <span class="font-medium text-zinc-800">{{ $submittedOrder->inventory->name }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2.5">
                            <span class="text-zinc-500 flex items-center space-x-1.5">
                                <i class="bi bi-stack text-zinc-400"></i>
                                <span>Jumlah Cetak</span>
                            </span>
                            <span class="font-semibold text-zinc-900">{{ number_format($submittedOrder->quantity) }} {{ $submittedOrder->inventory->unit }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2.5">
                            <span class="text-zinc-500 flex items-center space-x-1.5">
                                <i class="bi bi-clock text-zinc-400"></i>
                                <span>Waktu Masuk</span>
                            </span>
                            <span class="text-zinc-700">{{ $submittedOrder->created_at->format('H:i:s') }} WIB</span>
                        </div>
                        @if (!empty($submittedOrder->request_payload['notes']))
                            <div class="flex justify-between items-start py-2.5">
                                <span class="text-zinc-500 flex items-center space-x-1.5">
                                    <i class="bi bi-chat-left-text text-zinc-400"></i>
                                    <span>Catatan</span>
                                </span>
                                <span class="text-zinc-700 text-right max-w-[60%]">{{ $submittedOrder->request_payload['notes'] }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-center py-3 text-sm font-bold">
                            <span class="text-zinc-900">Total Biaya</span>
                            <span class="text-base text-zinc-900 font-mono">Rp {{ number_format($submittedOrder->total_price, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="p-3 bg-zinc-50 border border-zinc-200 rounded text-xs flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-zinc-600">
                            <i class="bi bi-hourglass-split text-zinc-500"></i>
                            <span>Status Antrean:</span>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-zinc-200 text-zinc-800 font-semibold text-[11px] uppercase tracking-wide">
                            Menunggu Panggilan
                        </span>
                    </div>

                    <div class="space-y-2 pt-2">
                        <button 
                            type="button" 
                            wire:click="resetForm" 
                            class="w-full inline-flex items-center justify-center space-x-2 py-2.5 px-4 bg-zinc-900 hover:bg-zinc-800 text-white text-xs sm:text-sm font-medium rounded transition-colors shadow-xs">
                            <i class="bi bi-plus-lg"></i>
                            <span>Buat Antrean Baru</span>
                        </button>
                        <a 
                            href="{{ route('admin.dashboard') }}" 
                            class="block w-full text-center py-2 text-xs text-zinc-500 hover:text-zinc-800 underline">
                            Pantau Dasbor Pengelola Toko
                        </a>
                    </div>
                </div>
            </div>

        @else
            {{-- Formulir Pemesanan Warga --}}
            <div class="bg-white border border-zinc-200 rounded-lg shadow-xs overflow-hidden">
                {{-- Header Form --}}
                <div class="px-6 py-4 border-b border-zinc-200 bg-zinc-50 flex items-center justify-between">
                    <div>
                        <h1 class="text-base font-bold text-zinc-900">Formulir Cetak Fotokopi</h1>
                        <p class="text-xs text-zinc-500">Isi identitas dan spesifikasi cetak Anda.</p>
                    </div>
                    <span class="inline-flex items-center space-x-1.5 text-[11px] font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                        <span>Antrean Aktif</span>
                    </span>
                </div>

                <form wire:submit="submitOrder" class="p-6 space-y-5">
                    {{-- Banner Notifikasi Kesalahan --}}
                    @if ($errorMessage)
                        <div class="p-3.5 rounded bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
                            <div class="font-bold flex items-center space-x-1.5">
                                <i class="bi bi-exclamation-octagon"></i>
                                <span>Permintaan Tidak Dapat Diproses</span>
                            </div>
                            <p>{{ $errorMessage }}</p>
                        </div>
                    @endif

                    {{-- Nama Pemesan --}}
                    <div>
                        <label for="customer_name" class="block text-xs font-semibold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Nama Pemesan <span class="text-red-600">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-zinc-400">
                                <i class="bi bi-person"></i>
                            </div>
                            <input 
                                type="text" 
                                id="customer_name" 
                                wire:model="customer_name" 
                                placeholder="Contoh: Budi Santoso"
                                class="w-full h-10 pl-9 pr-3 text-sm bg-white border border-zinc-300 rounded text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900">
                        </div>
                        @error('customer_name')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Pilihan Jenis Kertas --}}
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Pilihan Bahan Kertas <span class="text-red-600">*</span>
                        </label>
                        <div class="space-y-2">
                            @foreach ($inventories as $inv)
                                <label 
                                    class="flex items-center justify-between p-3 border rounded cursor-pointer transition-colors {{ $inventory_id == $inv->id ? 'border-zinc-900 bg-zinc-50' : 'border-zinc-200 hover:bg-zinc-50/60' }}">
                                    <div class="flex items-center space-x-3">
                                        <input 
                                            type="radio" 
                                            name="inventory_id" 
                                            value="{{ $inv->id }}" 
                                            wire:model.live="inventory_id" 
                                            class="w-4 h-4 text-zinc-900 border-zinc-300 focus:ring-zinc-900">
                                        <div>
                                            <div class="text-sm font-semibold text-zinc-900">{{ $inv->name }}</div>
                                            <div class="text-xs text-zinc-500">Rp {{ number_format($inv->price_per_unit, 0, ',', '.') }} per {{ $inv->unit }}</div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        @if ($inv->stock_qty <= 0)
                                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-zinc-100 text-zinc-500">Habis</span>
                                        @elseif ($inv->isCritical())
                                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200">Sisa: {{ $inv->stock_qty }}</span>
                                        @else
                                            <span class="text-[11px] font-medium px-2 py-0.5 rounded bg-zinc-100 text-zinc-700">Tersedia: {{ $inv->stock_qty }}</span>
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('inventory_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jumlah Lembar Cetak --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="quantity" class="block text-xs font-semibold uppercase tracking-wider text-zinc-700">
                                Jumlah Lembar <span class="text-red-600">*</span>
                            </label>
                            <span class="text-xs font-semibold text-zinc-800">
                                Estimasi: Rp {{ number_format($this->estimated_total, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button 
                                type="button" 
                                wire:click="$set('quantity', {{ max(1, $quantity - 5) }})" 
                                class="w-10 h-10 border border-zinc-300 bg-white hover:bg-zinc-100 text-zinc-800 rounded font-semibold text-xs select-none">
                                -5
                            </button>
                            <button 
                                type="button" 
                                wire:click="$set('quantity', {{ max(1, $quantity - 1) }})" 
                                class="w-10 h-10 border border-zinc-300 bg-white hover:bg-zinc-100 text-zinc-800 rounded font-semibold text-sm select-none">
                                -1
                            </button>
                            <input 
                                type="number" 
                                id="quantity" 
                                wire:model.live="quantity" 
                                min="1" 
                                max="10000"
                                class="flex-grow h-10 px-3 text-center text-sm font-bold bg-white border border-zinc-300 rounded text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900">
                            <button 
                                type="button" 
                                wire:click="$set('quantity', {{ $quantity + 1 }})" 
                                class="w-10 h-10 border border-zinc-300 bg-white hover:bg-zinc-100 text-zinc-800 rounded font-semibold text-sm select-none">
                                +1
                            </button>
                            <button 
                                type="button" 
                                wire:click="$set('quantity', {{ $quantity + 5 }})" 
                                class="w-10 h-10 border border-zinc-300 bg-white hover:bg-zinc-100 text-zinc-800 rounded font-semibold text-xs select-none">
                                +5
                            </button>
                        </div>
                        @error('quantity')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Catatan Tambahan --}}
                    <div>
                        <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Catatan Khusus <span class="text-zinc-400 font-normal">(Opsional)</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-zinc-400">
                                <i class="bi bi-chat-left-text"></i>
                            </div>
                            <input 
                                type="text" 
                                id="notes" 
                                wire:model="notes" 
                                placeholder="Contoh: Bolak-balik, jilid lakban"
                                class="w-full h-10 pl-9 pr-3 text-sm bg-white border border-zinc-300 rounded text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900">
                        </div>
                        @error('notes')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tombol Eksekusi --}}
                    <div class="pt-2">
                        <button 
                            type="submit" 
                            wire:loading.attr="disabled"
                            class="w-full h-11 bg-zinc-900 hover:bg-zinc-800 text-white font-medium rounded disabled:opacity-50 transition-colors flex items-center justify-center space-x-2 text-sm shadow-xs">
                            <span wire:loading.remove class="flex items-center space-x-1.5">
                                <i class="bi bi-ticket-perforated"></i>
                                <span>Ambil Nomor Antrean</span>
                            </span>
                            <span wire:loading class="flex items-center space-x-2">
                                <i class="bi bi-arrow-repeat animate-spin"></i>
                                <span>Memproses Pesanan...</span>
                            </span>
                        </button>
                        <p class="text-[11px] text-zinc-500 text-center mt-2">
                            Stok bahan otomatis dicadangkan ke sistem saat pesanan dikirim.
                        </p>
                    </div>
                </form>
            </div>
        @endif

    </div>
</div>
