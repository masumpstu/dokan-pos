<?php

use App\Http\Controllers;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

// ---- Installer (cPanel, no Terminal) ----
Route::get('/install', [InstallController::class, 'index'])->name('install');
Route::post('/install', [InstallController::class, 'install'])->name('install.run');

// ---- Guest ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:20,1');
    Route::post('/login/otp', [AuthController::class, 'sendLoginOtp'])->name('login.otp.send')->middleware('throttle:10,1');
    Route::post('/login/otp/verify', [AuthController::class, 'verifyLoginOtp'])->name('login.otp.verify')->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store')->middleware('throttle:10,1');
    Route::get('/register/verify', [AuthController::class, 'showVerify'])->name('register.verify');
    Route::post('/register/verify', [AuthController::class, 'verify'])->name('register.verify.store')->middleware('throttle:20,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.forgot');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->name('password.forgot.store')->middleware('throttle:10,1');
});

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/shop/new', [Controllers\ShopController::class, 'create'])->name('shop.create');
    Route::post('/shop/new', [Controllers\ShopController::class, 'store'])->name('shop.store');
    Route::post('/shop/{shop}/switch', [Controllers\ShopController::class, 'switch'])->name('shop.switch');

    // ---- Shop panel ----
    Route::middleware('shop')->group(function () {
        Route::get('/dashboard', [Controllers\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [Controllers\ShopController::class, 'profile'])->name('profile.edit');
        Route::put('/profile', [Controllers\ShopController::class, 'updateProfile'])->name('profile.update');

        Route::middleware('perm:users.view')->group(function () {
            Route::get('/staff', [Controllers\StaffController::class, 'index'])->name('staff.index');
            Route::post('/staff', [Controllers\StaffController::class, 'store'])->name('staff.store')->middleware('perm:users.add');
            Route::put('/staff/{user}', [Controllers\StaffController::class, 'update'])->name('staff.update')->middleware('perm:users.edit');
            Route::delete('/staff/{user}', [Controllers\StaffController::class, 'destroy'])->name('staff.destroy')->middleware('perm:users.delete');
            Route::get('/roles/create', [Controllers\StaffController::class, 'roleForm'])->name('roles.create')->middleware('perm:users.add');
            Route::post('/roles', [Controllers\StaffController::class, 'roleSave'])->name('roles.store')->middleware('perm:users.add');
            Route::get('/roles/{role}/edit', [Controllers\StaffController::class, 'roleForm'])->name('roles.edit')->middleware('perm:users.edit');
            Route::post('/roles/{role}', [Controllers\StaffController::class, 'roleSave'])->name('roles.update')->middleware('perm:users.edit');
            Route::delete('/roles/{role}', [Controllers\StaffController::class, 'roleDelete'])->name('roles.destroy')->middleware('perm:users.delete');
        });

        foreach (glob(__DIR__.'/shop/*.php') as $file) {
            require $file;
        }
    });

    // ---- Super admin ----
    Route::middleware('superadmin')->prefix('admin')->name('admin.')->group(function () {
        foreach (glob(__DIR__.'/admin/*.php') as $file) {
            require $file;
        }
    });
});

foreach (glob(__DIR__.'/public/*.php') as $file) {
    require $file;
}
