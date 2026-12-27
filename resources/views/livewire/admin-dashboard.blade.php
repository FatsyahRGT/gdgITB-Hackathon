<div wire:poll.5s class="py-6 sm:py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">

    {{-- Header Dasbor & Alat Kontrol --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-zinc-200 pb-5">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-2xl font-bold tracking-tight text-zinc-900">Dasbor Pengelola Toko</h1>
                <span class="inline-flex items-center space-x-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-zinc-100 text-zinc-700 border border-zinc-200">
                    <i class="bi bi-arrow-repeat text-zinc-500"></i>
                    <span>Sinkronisasi Tiap 5 Detik</span>
                </span>
            </div>
            <p class="text-xs text-zinc-500 mt-1">Pemantauan antrean pelanggan dan pengelolaan stok bahan baku kertas secara real-time.</p>
        </div>

        <div class="flex items-center space-x-2">
            <button 
                type="button" 
                wire:click="generateSignedUrl" 
                class="inline-flex items-center space-x-1.5 px-3 py-1.5 text-xs font-medium bg-white hover:bg-zinc-50 text-zinc-700 rounded border border-zinc-300 transition-colors shadow-xs">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Perbarui Token URL</span>
            </button>
            <a 
                href="{{ $generatedSignedUrl }}" 
                target="_blank" 
                class="inline-flex items-center space-x-1.5 px-3 py-1.5 text-xs font-medium bg-zinc-900 hover:bg-zinc-800 text-white rounded transition-colors shadow-xs">
                <span>Buka Form Antrean</span>
                <i class="bi bi-box-arrow-up-right text-[10px]"></i>
            </a>
        </div>
    </div>

    {{-- Pesan Notifikasi Sukses --}}
    @if ($actionSuccessMessage)
        <div class="p-3 bg-zinc-100 border border-zinc-300 rounded text-zinc-900 text-xs sm:text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-2 font-medium">
                <i class="bi bi-check-circle-fill text-zinc-700"></i>
                <span>{{ $actionSuccessMessage }}</span>
            </div>
            <button type="button" wire:click="$set('actionSuccessMessage', null)" class="text-zinc-500 hover:text-zinc-900 font-bold ml-2">
                &times;
            </button>
        </div>
    @endif

    {{-- 1. Peringatan Ketahanan Stok (Resilience Alert) --}}
    @if ($criticalInventories->isNotEmpty())
        <div class="bg-red-50 border border-red-300 text-red-900 p-4 rounded-lg space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-start space-x-2.5">
                    <span class="w-6 h-6 rounded bg-red-100 text-red-700 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="bi bi-exclamation-triangle-fill text-xs"></i>
                    </span>
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wide text-red-900">
                            Peringatan Ketahanan Stok (Resilience Alert)
                        </h2>
                        <p class="text-xs text-red-700 mt-0.5">
                            Bahan baku berikut telah mencapai atau di bawah batas siaga. Lakukan restock segera untuk mencegah kegagalan antrean.
                        </p>
                    </div>
                </div>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-red-200 text-red-800 self-start sm:self-auto">
                    {{ $criticalInventories->count() }} Bahan Kritis
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 pt-1">
                @foreach ($criticalInventories as $cItem)
                    <div class="bg-white border border-red-200 p-3 rounded flex items-center justify-between text-xs shadow-2xs">
                        <div>
                            <div class="font-bold text-zinc-900">{{ $cItem->name }}</div>
                            <div class="text-red-700 text-[11px]">Batas Siaga: {{ $cItem->threshold_limit }} {{ $cItem->unit }}</div>
                        </div>
                        <div class="text-right">
                            <span class="font-mono font-bold text-sm text-red-700">
                                {{ $cItem->stock_qty }} {{ $cItem->unit }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 2. Ringkasan Statistik Operasional --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-lg border border-zinc-200 shadow-xs">
            <div class="flex items-center justify-between text-zinc-500">
                <span class="text-[11px] font-semibold uppercase tracking-wider">Antrean Aktif</span>
                <i class="bi bi-people text-sm"></i>
            </div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ number_format($stats['pending_count']) }}</div>
            <div class="text-[11px] text-zinc-400 mt-0.5">Pesanan menunggu</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-zinc-200 shadow-xs">
            <div class="flex items-center justify-between text-zinc-500">
                <span class="text-[11px] font-semibold uppercase tracking-wider">Bahan Kritis</span>
                <i class="bi bi-box-seam text-sm"></i>
            </div>
            <div class="text-2xl font-bold {{ $stats['critical_stock_count'] > 0 ? 'text-red-700' : 'text-zinc-900' }} mt-1">
                {{ number_format($stats['critical_stock_count']) }}
            </div>
            <div class="text-[11px] text-zinc-400 mt-0.5">Item di bawah batas</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-zinc-200 shadow-xs">
            <div class="flex items-center justify-between text-zinc-500">
                <span class="text-[11px] font-semibold uppercase tracking-wider">Selesai Hari Ini</span>
                <i class="bi bi-check2-circle text-sm"></i>
            </div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ number_format($stats['completed_today']) }}</div>
            <div class="text-[11px] text-zinc-400 mt-0.5">Pesanan tuntas</div>
        </div>
        <div class="bg-white p-4 rounded-lg border border-zinc-200 shadow-xs">
            <div class="flex items-center justify-between text-zinc-500">
                <span class="text-[11px] font-semibold uppercase tracking-wider">Lembar Tercetak</span>
                <i class="bi bi-file-earmark-text text-sm"></i>
            </div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ number_format($stats['total_sheets_today']) }}</div>
            <div class="text-[11px] text-zinc-400 mt-0.5">Total kertas keluar</div>
        </div>
    </div>

    {{-- 3. Tautan Token Akses Antrean Publik --}}
    <div class="bg-white p-4 rounded-lg border border-zinc-200 shadow-xs space-y-1.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
            <div class="flex items-center space-x-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <i class="bi bi-link-45deg text-zinc-500"></i>
                <span>Tautan Akses Pelanggan (Signed URL)</span>
            </div>
            <span class="text-xs text-zinc-500">Otomatis kedaluwarsa setelah 30 menit</span>
        </div>
        <input 
            type="text" 
            readonly 
            value="{{ $generatedSignedUrl }}" 
            class="w-full text-xs font-mono bg-zinc-50 text-zinc-700 px-3 py-2 rounded border border-zinc-300 select-all focus:outline-none">
    </div>

    {{-- 4. Konten Utama: Antrean & Inventaris --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Kolom Kiri: Antrean Aktif & Riwayat (2 Kolom) --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Tabel Antrean Aktif --}}
            <div class="bg-white rounded-lg border border-zinc-200 shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 border-b border-zinc-200 bg-zinc-50 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <i class="bi bi-list-task text-zinc-500"></i>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900">Antrean Aktif Saat Ini</h3>
                    </div>
                    <span class="text-xs font-medium px-2 py-0.5 rounded bg-zinc-200 text-zinc-800">
                        {{ $pendingOrders->count() }} Menunggu
                    </span>
                </div>

                @if ($pendingOrders->isEmpty())
                    <div class="p-10 text-center text-xs text-zinc-500 space-y-2">
                        <div class="w-10 h-10 rounded-full bg-zinc-100 text-zinc-400 flex items-center justify-center mx-auto text-lg">
                            <i class="bi bi-inbox"></i>
                        </div>
                        <div class="font-medium text-zinc-700">Tidak ada antrean tertunda saat ini.</div>
                        <p class="text-zinc-400">Gunakan tautan pelanggan di atas untuk mencetak nomor antrean baru.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-zinc-50 text-[11px] font-semibold uppercase text-zinc-600 border-b border-zinc-200">
                                <tr>
                                    <th class="px-4 py-2.5">No. Antrean</th>
                                    <th class="px-4 py-2.5">Pelanggan</th>
                                    <th class="px-4 py-2.5">Bahan</th>
                                    <th class="px-4 py-2.5 text-right">Lembar</th>
                                    <th class="px-4 py-2.5 text-right">Biaya</th>
                                    <th class="px-4 py-2.5 text-center">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 font-normal">
                                @foreach ($pendingOrders as $order)
                                    <tr class="hover:bg-zinc-50/80 transition-colors">
                                        <td class="px-4 py-3 font-mono font-bold text-zinc-900 text-xs">
                                            {{ $order->order_code }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-zinc-900">{{ $order->customer_name }}</div>
                                            @if (!empty($order->request_payload['notes']))
                                                <div class="text-[11px] text-zinc-500 italic">{{ $order->request_payload['notes'] }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-zinc-700">
                                            {{ $order->inventory->name }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-medium text-zinc-900">
                                            {{ number_format($order->quantity) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-xs font-medium text-zinc-900 font-mono">
                                            Rp {{ number_format($order->total_price, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex items-center justify-center space-x-1.5">
                                                <button 
                                                    type="button" 
                                                    wire:click="completeOrder({{ $order->id }})" 
                                                    class="inline-flex items-center space-x-1 px-2.5 py-1 text-xs font-medium bg-zinc-900 text-white rounded hover:bg-zinc-800 transition-colors shadow-2xs">
                                                    <i class="bi bi-check-lg"></i>
                                                    <span>Selesai</span>
                                                </button>
                                                <button 
                                                    type="button" 
                                                    wire:click="cancelOrder({{ $order->id }})" 
                                                    onclick="return confirm('Batalkan pesanan ini dan kembalikan {{ $order->quantity }} lembar ke inventaris?')"
                                                    class="inline-flex items-center space-x-1 px-2 py-1 text-xs font-medium text-red-700 border border-zinc-300 hover:bg-red-50 rounded transition-colors">
                                                    <i class="bi bi-x-lg"></i>
                                                    <span>Batal</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Riwayat Pesanan Selesai --}}
            <div class="bg-white rounded-lg border border-zinc-200 shadow-xs overflow-hidden">
                <div class="px-5 py-3 border-b border-zinc-200 bg-zinc-50 flex items-center space-x-2">
                    <i class="bi bi-clock-history text-zinc-500"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-700">Riwayat Pesanan Baru Diselesaikan</h3>
                </div>
                @if ($completedOrders->isEmpty())
                    <div class="p-6 text-center text-xs text-zinc-400">Belum ada pesanan diselesaikan hari ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-zinc-50 text-zinc-600 border-b border-zinc-200">
                                <tr>
                                    <th class="px-4 py-2">Kode</th>
                                    <th class="px-4 py-2">Pelanggan</th>
                                    <th class="px-4 py-2">Bahan</th>
                                    <th class="px-4 py-2 text-right">Kuantitas</th>
                                    <th class="px-4 py-2 text-right">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 text-zinc-700">
                                @foreach ($completedOrders as $cOrd)
                                    <tr>
                                        <td class="px-4 py-2 font-mono font-medium text-zinc-900">{{ $cOrd->order_code }}</td>
                                        <td class="px-4 py-2 font-medium text-zinc-900">{{ $cOrd->customer_name }}</td>
                                        <td class="px-4 py-2">{{ $cOrd->inventory->name }}</td>
                                        <td class="px-4 py-2 text-right font-medium text-zinc-900">{{ number_format($cOrd->quantity) }}</td>
                                        <td class="px-4 py-2 text-right text-zinc-500">{{ $cOrd->updated_at->format('H:i') }} WIB</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: Status Stok, Restock, & Ledger --}}
        <div class="space-y-6">

            {{-- Status Inventaris Kertas --}}
            <div class="bg-white rounded-lg border border-zinc-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-zinc-200 bg-zinc-50 flex items-center space-x-2">
                    <i class="bi bi-stack text-zinc-500"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900">Status Inventaris Kertas</h3>
                </div>
                <div class="p-3 space-y-2">
                    @foreach ($inventories as $inv)
                        <div class="p-3 rounded border {{ $inv->isCritical() ? 'border-red-300 bg-red-50/50' : 'border-zinc-200 bg-zinc-50/50' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-xs sm:text-sm text-zinc-900">{{ $inv->name }}</span>
                                <span class="text-xs font-mono font-bold {{ $inv->isCritical() ? 'text-red-700' : 'text-zinc-900' }}">
                                    {{ number_format($inv->stock_qty) }} {{ $inv->unit }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-zinc-500 mt-1">
                                <span>Batas Siaga: {{ $inv->threshold_limit }} {{ $inv->unit }}</span>
                                <span>Rp {{ number_format($inv->price_per_unit, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Form Tambah Stok (Restock) --}}
            <div class="bg-white rounded-lg border border-zinc-200 shadow-xs p-4">
                <div class="flex items-center space-x-2 mb-3">
                    <i class="bi bi-box-arrow-in-down text-zinc-500"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900">Restock Bahan Baku</h3>
                </div>
                <form wire:submit="submitRestock" class="space-y-3 text-xs">
                    <div>
                        <label for="restock_inventory_id" class="block font-medium text-zinc-700 mb-1">Pilih Kertas</label>
                        <select 
                            id="restock_inventory_id" 
                            wire:model="restock_inventory_id" 
                            class="w-full h-8 px-2 bg-white border border-zinc-300 rounded text-xs text-zinc-900 focus:outline-none focus:border-zinc-900">
                            @foreach ($inventories as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->name }} (Sisa: {{ $inv->stock_qty }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="restock_quantity" class="block font-medium text-zinc-700 mb-1">Jumlah Lembar Masuk</label>
                        <input 
                            type="number" 
                            id="restock_quantity" 
                            wire:model="restock_quantity" 
                            min="1" 
                            class="w-full h-8 px-2 bg-white border border-zinc-300 rounded text-xs font-medium text-zinc-900 focus:outline-none focus:border-zinc-900">
                    </div>

                    <div>
                        <label for="restock_notes" class="block font-medium text-zinc-700 mb-1">Keterangan / Faktur</label>
                        <input 
                            type="text" 
                            id="restock_notes" 
                            wire:model="restock_notes" 
                            placeholder="Contoh: Faktur Grosir No. 102"
                            class="w-full h-8 px-2 bg-white border border-zinc-300 rounded text-xs text-zinc-900 focus:outline-none focus:border-zinc-900">
                    </div>

                    <button 
                        type="submit" 
                        class="w-full inline-flex items-center justify-center space-x-1.5 h-8 bg-zinc-900 hover:bg-zinc-800 text-white font-medium rounded text-xs transition-colors shadow-xs">
                        <i class="bi bi-plus-circle"></i>
                        <span>Simpan Restock</span>
                    </button>
                </form>
            </div>

            {{-- Buku Besar Mutasi (Ledger) --}}
            <div class="bg-white rounded-lg border border-zinc-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-zinc-200 bg-zinc-50 flex items-center space-x-2">
                    <i class="bi bi-journal-text text-zinc-500"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900">Buku Besar Audit Terkini</h3>
                </div>
                <div class="divide-y divide-zinc-200 max-h-72 overflow-y-auto">
                    @forelse ($recentTransactions as $tx)
                        <div class="p-3 text-xs">
                            <div class="flex items-center justify-between font-mono">
                                <span class="font-medium text-zinc-900">{{ $tx->inventory->name }}</span>
                                <span class="font-bold {{ $tx->amount_changed < 0 ? 'text-red-700' : 'text-zinc-900' }}">
                                    {{ $tx->amount_changed > 0 ? '+' : '' }}{{ $tx->amount_changed }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-zinc-500 mt-1">
                                <span class="capitalize">{{ str_replace('_', ' ', $tx->type) }}</span>
                                <span>Saldo: {{ $tx->stock_after }}</span>
                            </div>
                            @if ($tx->notes)
                                <div class="text-[10px] text-zinc-400 mt-0.5 truncate">{{ $tx->notes }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="p-4 text-center text-xs text-zinc-400">Belum ada transaksi mutasi.</div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

</div>
