<?php

declare(strict_types=1);

use App\Livewire\AdminDashboard;
use App\Livewire\PublicOrderForm;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

/*
|--------------------------------------------------------------------------
| Web Routes - CopyHub Engine
|--------------------------------------------------------------------------
*/

// Landing Page Navigasi Utama
Route::get('/', function () {
    $signedUrl = URL::temporarySignedRoute('queue.join', Carbon::now()->addMinutes(30));

    return view('welcome', compact('signedUrl'));
})->name('home');

// Gerbang Masuk Publik Otomatis (Menerbitkan Tautan Bertanda Tangan Kriptografis)
Route::get('/queue', function () {
    return redirect()->to(
        URL::temporarySignedRoute('queue.join', Carbon::now()->addMinutes(30))
    );
})->name('queue.entry');

// Formulir Antrean Mandiri Warga (Dilindungi Signed URL Middleware)
Route::get('/queue/join', PublicOrderForm::class)
    ->name('queue.join')
    ->middleware('signed');

// Dasbor Pemilik Toko & Pengawasan Antrean Real-Time
Route::get('/admin/dashboard', AdminDashboard::class)
    ->name('admin.dashboard');
