<?php

declare(strict_types = 1);

use App\Http\Controllers\{AuthController, ClientController, FaqController, InformativeController, InformativeTypeController, UserController};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLoginForm']);
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/home', fn () => view('dashboard'));
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('/informatives', [InformativeController::class, 'index'])->name('informatives.index');
    Route::get('/informatives/create', [InformativeController::class, 'create'])->name('informatives.create');
    Route::post('/informatives', [InformativeController::class, 'store'])->name('informatives.store');
    Route::get('/informatives/{informative}/edit', [InformativeController::class, 'edit'])->name('informatives.edit');
    Route::put('/informatives/{informative}', [InformativeController::class, 'update'])->name('informatives.update');
    Route::get('/informatives/{informative}', [InformativeController::class, 'show'])->name('informatives.show');
    Route::delete('/informatives/{informative}', [InformativeController::class, 'destroy'])->name('informatives.destroy');

    Route::get('/informative-types', [InformativeTypeController::class, 'index'])->name('informative-types.index');
    Route::get('/informative-types/create', [InformativeTypeController::class, 'create'])->name('informative-types.create');
    Route::post('/informative-types', [InformativeTypeController::class, 'store'])->name('informative-types.store');
    Route::get('/informative-types/{informativeType}/edit', [InformativeTypeController::class, 'edit'])->name('informative-types.edit');
    Route::put('/informative-types/{informativeType}', [InformativeTypeController::class, 'update'])->name('informative-types.update');
    Route::get('/informative-types/{informativeType}', [InformativeTypeController::class, 'show'])->name('informative-types.show');
    Route::delete('/informative-types/{informativeType}', [InformativeTypeController::class, 'destroy'])->name('informative-types.destroy');

    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::get('/faqs/create', [FaqController::class, 'create'])->name('faqs.create');
    Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
    Route::get('/faqs/{faq}/edit', [FaqController::class, 'edit'])->name('faqs.edit');
    Route::put('/faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
    Route::get('/faqs/{faq}', [FaqController::class, 'show'])->name('faqs.show');
    Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');
});
