# CopyHub — Zero-Friction Copy Shop Automation Engine

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![Livewire 3](https://img.shields.io/badge/Livewire-3.x-FB70A9?style=flat&logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4-38B2AC?style=flat&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![SQLite WAL](https://img.shields.io/badge/Database-SQLite_WAL-003B57?style=flat&logo=sqlite&logoColor=white)](https://sqlite.org)
[![Tests Passing](https://img.shields.io/badge/Tests-17%20Passed-emerald?style=flat&logo=checkmarx&logoColor=white)](tests)

> **CopyHub** adalah sistem otomatisasi operasional fotokopi *Zero-Friction* yang mengintegrasikan antrean publik pelanggan dengan mutasi inventaris fisik hulu secara atomik (*The Atomic Closed-Loop*). Pelanggan memesan langsung dari ponsel via tautan bertanda tangan kriptografis (*Signed URL*) tanpa perlu registrasi akun, sementara pemilik toko memantau antrean dan peringatan dini stok kritis secara *real-time*.

---

## 📑 Daftar Isi
- [Keunggulan Arsitektur](#-keunggulan-arsitektur)
- [Prasyarat Sistem](#-prasyarat-sistem)
- [Panduan Instalasi & Menjalankan Aplikasi](#-panduan-instalasi--menjalankan-aplikasi)
- [Peta Navigasi & URL Akses](#-peta-navigasi--url-akses)
- [Skenario Uji Coba Demo (Hackathon Ready)](#-skenario-uji-coba-demo-hackathon-ready)
- [Pengujian Otomatis (Test Suite)](#-pengujian-otomatis-test-suite)
- [Struktur & Berkas Arsitektur](#-struktur--berkas-arsitektur)

---

## ⚡ Keunggulan Arsitektur

1. **The Atomic Closed-Loop Engine:** Mutasi stok fisik pada tabel `inventories`, penerbitan nomor antrean pada `orders`, dan rekam audit permanen pada `transactions` dieksekusi dalam satu transaksi database tunggal (`DB::transaction`). Eliminasi 100% risiko selisih hitungan stok dan *race condition*.
2. **Signed URLs Security (No-Login Friction):** Keamanan akses publik mengandalkan token kriptografis berbatas waktu (30 menit) menggunakan fitur bawaan Laravel (`URL::temporarySignedRoute`). Pelanggan tidak dibebani proses login atau pemasangan aplikasi.
3. **Resilience Alert (Deteksi Siaga Kritis):** Evaluasi otomatis pasca-transaksi. Jika stok fisik $\le$ ambang batas aman (`threshold_limit`), banner merah darurat langsung muncul di layar pemilik toko.
4. **Livewire 3 SSR Reactivity:** Pembaruan data antrean dan status stok otomatis setiap 5 detik (`wire:poll.5s`) murni *Server-Side Rendering* tanpa beban kompilasi SPA yang rumit.
5. **Anti-Slop UI Standard:** Antarmuka bersih, kontras tinggi (WCAG AA), tombol ramah jari ($\ge 44\text{px}$), dan bebas ornamen artifisial AI (tanpa gradien ungu-biru generik, tanpa emoji dekoratif, tanpa metrik palsu).

---

## 🛠️ Prasyarat Sistem

Pastikan lingkungan lokal Anda telah terpasang:
- **PHP:** **PHP 8.5.12** *(Telah terpasang di `C:\laragon\bin\php\php-8.5.12-Win32-vs17-x64`)*. Mendukung penuh ekstensi SQLite WAL dan fitur modern PHP 8.5.
- **Composer:** $\ge 2.2$
- **Node.js & NPM:** Node.js $\ge 18$ dan NPM $\ge 9$
- **SQLite 3**

---

## 🚀 Panduan Instalasi & Menjalankan Aplikasi

Ikuti langkah-langkah ringkas berikut di terminal Anda (PowerShell / Bash):

### 1. Masuk ke Direktori Proyek
```powershell
cd C:\laragon\www\CopyHub
```

### 2. Konfigurasi Berkas Environment (`.env`)
Salin berkas template `.env` jika belum ada dan pastikan koneksi SQLite aktif:
```powershell
copy .env.example .env
```
Pastikan baris konfigurasi database pada `.env` adalah:
```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### 4. Pasang Dependensi PHP (Composer)
```powershell
composer install
```

### 5. Buat Berkas Database & Kunci Aplikasi
```powershell
php artisan key:generate
New-Item -ItemType File -Force -Path "database/database.sqlite"
```

### 6. Jalankan Migrasi & Database Seeder
Perintah ini akan membuat struktur tabel `inventories`, `orders`, `transactions`, dan mengisi data awal material kertas:
```powershell
php artisan migrate:fresh --seed
```

### 7. Pasang Dependensi Aset & Build Frontend (Tailwind v4)
```powershell
npm install
npm run build
```

### 8. Jalankan Server Aplikasi CopyHub
Buka terminal dan jalankan server pengembangan Laravel:
```powershell
php artisan serve
```
Aplikasi sekarang berjalan di: **`http://localhost:8000`**

*(Opsional untuk pengembangan aktif styling/frontend: jalankan `npm run dev` di jendela terminal terpisah).*

---

## 🌐 Peta Navigasi & URL Akses

| Halaman | URL Akses | Deskripsi & Peran Pengguna |
| :--- | :--- | :--- |
| **Halaman Utama** | `http://localhost:8000/` | Portal landing page navigasi gerbang warga & admin. |
| **Gerbang Antrean Publik** | `http://localhost:8000/queue` | **Simulasi Scan QR Warga:** Mengarahkan ke form pesanan bertanda tangan valid otomatis. |
| **Formulir Antrean Mandiri** | `http://localhost:8000/queue/join` | Formulir order publik (wajib diakses via *Signed URL*). |
| **Dasbor Pemilik Toko** | `http://localhost:8000/admin/dashboard` | Konsol pengawasan antrean *real-time*, peringatan stok, dan mutasi. |

---

## 🧪 Skenario Uji Coba Demo (Hackathon Ready)

Untuk mendemonstrasikan keandalan *Zero-Friction* dan *Atomic Closed-Loop*, ikuti 4 skenario uji coba berikut:

### Skenario 1: Pemesanan Antrean Berhasil (*Happy Path*)
1. Buka browser pada dua tab berdampingan (*split screen*):
   - **Tab Kiri:** `http://localhost:8000/admin/dashboard` (Layar Pemilik)
   - **Tab Kanan:** `http://localhost:8000/queue` (Layar Warga)
2. Di Tab Kanan (Warga): Masukkan nama `Budi Santoso`, pilih `HVS A4 70gr`, ketik `50` lembar, klik **"Antre Sekarang"**.
3. **Hasil:**
   - Warga langsung menerima nomor antrean (misal: `ORD-20261108-XXXX`).
   - Tanpa me-refresh browser, Tab Kiri (Admin) otomatis menampilkan antrean `Budi Santoso` dalam 5 detik (`wire:poll`).
   - Stok fisik `HVS A4 70gr` berkurang tepat 50 lembar dan tercatat pada buku besar mutasi audit (*Ledger*).

### Skenario 2: Pencegahan Kehabisan Stok (*Fail-Fast Guard*)
1. Pada form warga (`http://localhost:8000/queue`), pilih jenis kertas dengan sisa terbatas (misal: `HVS A4 80gr`).
2. Masukkan jumlah pesanan yang melebihi stok yang ada (misal: `500` lembar).
3. Klik **"Antre Sekarang"**.
4. **Hasil:**
   - Sistem menolak transaksi dan menampilkan banner merah: *"Stok kertas tidak mencukupi"*.
   - Tidak ada pesanan palsu yang dibuat, dan transaksi database otomatis di-*rollback* total tanpa efek samping.

### Skenario 3: Peringatan Ketahanan Stok (*Resilience Red Alert*)
1. Perhatikan pada Dasbor Pemilik (`/admin/dashboard`), terdapat banner siaga merah:
   > **PERINGATAN KETAHANAN STOK (RESILIENCE ALERT): SIAGA KRITIS**
2. Bahan baku `HVS A4 80gr` tersisa 60 lembar (di bawah batas ambang 100 lembar).
3. Lakukan **Restock** cepat melalui panel samping kanan admin: masukkan `400` lembar, klik *"Simpan Restock Atomik"*.
4. **Hasil:** Banner siaga merah otomatis hilang seketika karena stok telah kembali normal di atas ambang batas.

### Skenario 4: Penyelesaian Antrean & Pembatalan dengan Pengembalian Stok
1. Pada tabel antrean aktif admin, klik tombol hitam **"Selesai"** pada salah satu pesanan warga. Pesanan berpindah ke riwayat penyelesaian.
2. Jika ada pesanan yang dibatalkan, klik **"Batal"**.
3. **Hasil:** Status berubah menjadi `cancelled`, dan jumlah lembar kertas otomatis dikembalikan (*refunded*) ke stok master serta tercatat sebagai mutasi audit bertipe `cancellation_refund`.

---

## 🏆 Pengujian Otomatis (Test Suite)

CopyHub dilengkapi dengan cakupan pengujian unit dan fitur lengkap (17 tests, 47 assertions):

```powershell
php artisan test
```

### Matriks Cakupan Uji:
- `OrderServiceTest`: Memvalidasi transaksi atomik, rollback saat stok kurang, penyelesaian pesanan, pembatalan stok refund, dan kalkulasi status kritis.
- `PublicOrderFormTest`: Memvalidasi penolakan URL tanpa signature kriptografis (HTTP 403), validasi input, pendaftaran antrean via Livewire, dan pesan kegagalan stok.
- `AdminDashboardTest`: Memvalidasi rendering antarmuka, deteksi banner siaga kritis, aksi penyelesaian pesanan, dan penambahan restock manual.

---

## 📂 Struktur & Berkas Arsitektur

Dokumentasi arsitektur lengkap tersimpan pada folder [`dokumen penting`](file:///c:/laragon/www/CopyHub/dokumen%20penting):
- [`SYSTEM_BLUEPRINT.md`](file:///c:/laragon/www/CopyHub/SYSTEM_BLUEPRINT.md): Dokumen induk arsitektur teknis sistem CopyHub.
- [`dokumen penting/PRD.md`](file:///c:/laragon/www/CopyHub/dokumen%20penting/PRD.md): *Product Requirement Document* MVP.
- [`dokumen penting/DFD.md`](file:///c:/laragon/www/CopyHub/dokumen%20penting/DFD.md): Diagram alir data konteks & Level 1.
- [`dokumen penting/ERD.md`](file:///c:/laragon/www/CopyHub/dokumen%20penting/ERD.md): Definisi struktur data relasional `inventories`, `orders`, dan `transactions`.
- [`dokumen penting/EFD.md`](file:///c:/laragon/www/CopyHub/dokumen%20penting/EFD.md): Pemetaan fungsi domain & arsitektur *Atomic Closed-Loop*.
- [`dokumen penting/ActivityDiagram.md`](file:///c:/laragon/www/CopyHub/dokumen%20penting/ActivityDiagram.md): Diagram alur aktivitas pesanan dan resilience loop.
- [`dokumen penting/UIUX.md`](file:///c:/laragon/www/CopyHub/dokumen%20penting/UIUX.md): Spesifikasi antarmuka *Anti-Slop UI* dan standar aksesibilitas kontras.

---

## 📜 Lisensi
Aplikasi ini dikembangkan untuk kebutuhan operasional gerai fotokopi otomatis dan kompetisi hackathon di bawah lisensi terbuka [MIT License](LICENSE).
