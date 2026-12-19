<?php

/** TelUFound - Browser routes for public, user, and administrator workflows. */

use App\Enums\ItemStatus;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ItemModerationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Models\Item;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/bahasa/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['id', 'en'], true), 404);
    session(['locale' => $locale]);

    return redirect()->route('home')->withCookie(cookie()->forever('locale', $locale));
})->name('locale.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'createLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/daftar', [AuthController::class, 'createRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:registration')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard')->with('success', __('Email berhasil diverifikasi.'));
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', __('Tautan verifikasi baru telah dikirim.'));
    })->middleware('throttle:6,1')->name('verification.send');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/', function () {
        return view('welcome', [
            'recentItems' => Item::query()->visible()->whereHas('images')->with('images')->latestFirst()->take(6)->get(),
            'activeCount' => Item::query()->visible()->where('status', ItemStatus::Active->value)->count(),
            'reunitedCount' => Item::query()->visible()->where('status', ItemStatus::Completed->value)->count(),
        ]);
    })->name('home');
    Route::view('/tentang', 'about')->name('about');
    Route::get('/barang', [ItemController::class, 'index'])->name('items.index');
    Route::get('/barang/{item}', [ItemController::class, 'show'])->name('items.show');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/lapor', [ItemController::class, 'create'])->name('items.create');
    Route::get('/lapor-hilang', fn () => redirect()->route('items.create', ['type' => 'hilang']))->name('items.create.lost');
    Route::get('/lapor-temuan', fn () => redirect()->route('items.create', ['type' => 'temuan']))->name('items.create.found');
    Route::post('/barang', [ItemController::class, 'store'])->middleware('throttle:upload')->name('items.store');
    Route::get('/barang/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/barang/{item}', [ItemController::class, 'update'])->middleware('throttle:upload')->name('items.update');
    Route::post('/barang/{item}/aksi', [ItemController::class, 'action'])->name('items.action');
    Route::put('/profil/kontak', [ProfileController::class, 'updateContact'])->name('profile.contact.update');

    Route::post('/barang/{item}/laporkan', [ReportController::class, 'store'])->middleware('throttle:reports')->name('reports.store');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

Route::prefix('admin')->as('admin.')->middleware(['auth', 'verified', 'admin'])->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/laporan', [ItemModerationController::class, 'index'])->name('items.index');
    Route::put('/laporan/{item}', [ItemModerationController::class, 'update'])->name('items.update');
    Route::delete('/laporan/{item}', [ItemModerationController::class, 'destroy'])->name('items.destroy');
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::put('/pengguna/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::get('/moderasi', [AdminReportController::class, 'index'])->name('reports.index');
    Route::put('/moderasi/{report}', [AdminReportController::class, 'update'])->name('reports.update');
});
