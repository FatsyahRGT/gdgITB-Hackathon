# UI/UX Specification: CopyHub Zero-Friction Interface
**Status:** Architecture Blueprint v1.0  
**Design Standard:** Anti-Slop UI & Clean Human Interface  
**Styling Framework:** Tailwind CSS v4  

---

## 1. Filosofi Desain Anti-Slop (*Anti-Slop UI Principles*)

Antarmuka CopyHub dibangun berdasarkan disiplin ketat untuk mengeliminasi segala bentuk ornamen buatan AI yang tidak fungsional (*AI Slop*):

1. **Bebas Gradien & Cahaya Artifisial:** Dilarang menggunakan gradien ungu-biru generik (*generic blue-purple gradient*) atau efek pendaran cahaya (*glow effect*) yang tidak bermakna. Seluruh permukaan menggunakan warna solid dengan batas pemisah (*border*) yang tegas dan berstruktur.
2. **Restriksi Glassmorphism & Radius:** Tidak ada kartu melayang (*floating cards*) dengan efek blur berlebihan. Sudut elemen menggunakan radius proporsional dan konsisten (`rounded-md` atau `rounded-lg`), bukan bentuk pil (*pill shape*) seragam pada semua komponen.
3. **Bebas Emoji Dekoratif:** Teks antarmuka, tombol, dan label bebas dari emoji acak (misal: 🚀, 🔥, 📈). Makna dan hierarki dibangun melalui tipografi yang lugas dan pemilihan kata yang presisi.
4. **Data Riil & Status Jujur:** Tidak ada grafik statistik palsu dengan angka rekaan (+12% dsb.). Dasbor hanya menampilkan angka inventaris nyata dan daftar antrean yang sedang aktif. Indikator status hanya aktif jika menandai keadaan nyata.
5. **Tipografi Cepat & Terbaca:** Menggunakan *system font stack* bawaan sistem operasi untuk eliminasi total *Font Layout Shift* (CLS) dan memangkas waktu pemuatan menjadi 0 milidetik.

---

## 2. Palet Warna & Kontras Aksesibilitas (WCAG 2.1 AA)

| Peran Warna | Tailwind v4 Token | Kode Hex (Nilai) | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Canvas / Background** | `bg-zinc-50` / `bg-white` | `#FAFAFA` / `#FFFFFF` | Latar belakang utama aplikasi, terang dan bersih. |
| **Surface / Card** | `bg-white` / `border-zinc-200` | `#FFFFFF` / `#E4E4E7` | Kartu form dan kontainer tabel dengan batas halus. |
| **Text Primary** | `text-zinc-900` | `#18181B` | Judul, label penting, dan angka kuantitas (kontras > 12:1). |
| **Text Secondary** | `text-zinc-600` | `#52525B` | Teks keterangan, satuan, dan metadata pendukung. |
| **Primary Action** | `bg-zinc-900` hover `bg-zinc-800` | `#18181B` / `#27272A` | Tombol CTA utama ("Antre Sekarang", "Selesaikan"). |
| **Critical Alert** | `bg-red-600` / `border-red-700` | `#DC2626` / `#B91C1C` | Peringatan stok di bawah ambang batas (High Urgency). |
| **Success Badge** | `bg-emerald-50` `text-emerald-700` | `#ECFDF5` / `#047857` | Lencana status pesanan `completed`. |
| **Pending Badge** | `bg-amber-50` `text-amber-700` | `#FFFBEB` / `#B45309` | Lencana status antrean `pending`. |

---

## 3. Spesifikasi Antarmuka Pengguna

### 3.1 Layar Publik Warga (Mobile-First Public Queue)
- **Karakteristik:** *Single-Column Stacked*, fokus penuh pada penyelesaian transaksi cepat (< 30 detik).
- **Elemen Komponen:**
  1. **Header Ringkas:** Nama gerai fotokopi dan indikator status layanan (Buka).
  2. **Formulir Satu Kolom:**
     - Input Teks: *Nama Pemesan* (Placeholder: `Contoh: Budi Santoso`).
     - Dropdown / Radio Pilihan Kertas: Diambil langsung dari database inventaris aktif, menampilkan nama kertas dan harga per lembar secara transparan.
     - Input Angka: *Jumlah Lembar* dengan tombol penyesuaian kuantitas yang mudah ditekan jari (*touch-friendly*, tinggi minimal 44px).
     - Ringkasan Otomatis: Menampilkan kalkulasi total biaya sebelum konfirmasi.
  3. **Tombol Eksekusi:** Tombol penuh (*full-width*) "Antre Sekarang" dengan kontras hitam-putih tegas.
  4. **Layar Tanda Terima (Receipt Screen):** Ditampilkan otomatis pasca-submit, memuat *Nomor Antrean Besar*, estimasi waktu tunggu, dan tombol cetak bukti/tutup.

### 3.2 Layar Pemilik Toko (Operator / Admin Console)
- **Karakteristik:** Antarmuka operasional fungsional tanpa distraksi ornamen.
- **Elemen Komponen:**
  1. **Banner Siaga Stok Kritis (Conditional Red Alert):**
     - Hanya muncul apabila ada material yang `stock_qty <= threshold_limit`.
     - Menampilkan nama kertas, sisa lembar fisik, dan batas ambang kritis dengan aksi cepat ke menu restock.
  2. **Tabel Antrean Aktif (Real-Time Queue Table):**
     - Kolom: `No. Antrean`, `Nama Warga`, `Kebutuhan Cetak`, `Jumlah`, `Waktu Masuk`, `Aksi`.
     - Aksi Cepat: Tombol "Selesaikan" (`wire:click="completeOrder(id)"`) untuk memperbarui status seketika.
     - Diperbarui otomatis menggunakan Livewire polling `wire:poll.5s`.
  3. **Panel Ringkasan Stok (Inventory Status Grid):**
     - Menampilkan kondisi stok fisik setiap bahan baku beserta status kesehatan inventaris (`Aman` vs `Kritis`).
