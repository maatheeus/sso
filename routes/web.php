<?php

declare(strict_types = 1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\InformativeController;
use App\Http\Controllers\InformativeTypeController;
use App\Http\Controllers\PermissionGroupController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::redirect('/', '/login');
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/home', fn () => view('dashboard'))->name('home');

    Route::resource('users', UserController::class)->middleware('can:users.view');
    Route::resource('clients', ClientController::class)->middleware('can:clients.view');
    Route::patch('/clients/{client}/cnpj', [ClientController::class, 'updateCnpj'])->name('clients.updateCnpj')->middleware('can:clients.view');
    Route::patch('/clients/{client}/status', [ClientController::class, 'toggleStatus'])->name('clients.toggleStatus')->middleware('can:clients.view');
    Route::resource('informatives', InformativeController::class)->middleware('can:informatives.view');
    Route::resource('informative-types', InformativeTypeController::class)->middleware('can:informative-types.view');
    Route::resource('faqs', FaqController::class)->middleware('can:faqs.view');

    Route::middleware('can:permissions.manage')->group(function () {
        Route::get('/permissions', [PermissionGroupController::class, 'index'])->name('permissions.index');
        Route::get('/permissions/{group}/edit', [PermissionGroupController::class, 'edit'])->name('permissions.edit');
        Route::put('/permissions/{group}', [PermissionGroupController::class, 'update'])->name('permissions.update');
    });
});
