<?php

use App\Http\Controllers\Admin\AllowedIpController;
use App\Http\Controllers\Admin\ImageRequestController;
use App\Http\Controllers\Admin\UploadFileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\PublicUploadController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/solicitudes');

// ---- Customer-facing upload page (no login, unguessable UUID link) ----
Route::prefix('e')->name('public.')->middleware('throttle:60,1')->group(function () {
    Route::get('{uuid}', [PublicUploadController::class, 'show'])->name('show');
    Route::post('{uuid}', [PublicUploadController::class, 'store'])->name('store');
});

// ---- Agent login ----
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:6,1');
});
Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---- Password change (forced on first login when the agent has a temporary password) ----
Route::middleware(['auth', 'office.network', 'password.changed'])->group(function () {
    Route::get('cambiar-clave', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('cambiar-clave', [PasswordChangeController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

// ---- Agent panel ----
Route::middleware(['auth', 'office.network', 'password.changed'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin')->group(function () {
        Route::get('seguridad', [AllowedIpController::class, 'index'])->name('security.index');
        Route::post('seguridad', [AllowedIpController::class, 'store'])->name('security.store');
        Route::delete('seguridad/{allowedIp}', [AllowedIpController::class, 'destroy'])->name('security.destroy');

        Route::get('usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('usuarios/crear', [UserController::class, 'create'])->name('users.create');
        Route::post('usuarios', [UserController::class, 'store'])->name('users.store');
        Route::post('usuarios/{user}/restablecer', [UserController::class, 'resetPassword'])->name('users.reset');
    });

    Route::get('solicitudes', [ImageRequestController::class, 'index'])->name('requests.index');
    Route::get('solicitudes/crear', [ImageRequestController::class, 'create'])->name('requests.create');
    Route::post('solicitudes', [ImageRequestController::class, 'store'])->name('requests.store');
    Route::get('solicitudes/{imageRequest}', [ImageRequestController::class, 'show'])->name('requests.show');
    Route::post('solicitudes/{imageRequest}/cancelar', [ImageRequestController::class, 'cancel'])->name('requests.cancel');
    Route::post('solicitudes/{imageRequest}/reabrir', [ImageRequestController::class, 'reopen'])->name('requests.reopen');

    Route::get('solicitudes/{imageRequest}/zip', [UploadFileController::class, 'zip'])->name('uploads.zip');
    Route::get('solicitudes/{imageRequest}/imagenes/{upload}', [UploadFileController::class, 'show'])->name('uploads.show');
    Route::get('solicitudes/{imageRequest}/imagenes/{upload}/descargar', [UploadFileController::class, 'download'])->name('uploads.download');
    Route::delete('solicitudes/{imageRequest}/imagenes/{upload}', [UploadFileController::class, 'destroy'])->name('uploads.destroy');
});
