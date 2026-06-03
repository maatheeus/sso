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
    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
    Route::get('/usuarios/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    Route::get('/usuarios/{user}', [UserController::class, 'show'])->name('users.show');
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/clientes', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clientes/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clientes', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clientes/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
    Route::put('/clientes/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::get('/clientes/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::delete('/clientes/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('/informativos', [InformativeController::class, 'index'])->name('informatives.index');
    Route::get('/informativos/create', [InformativeController::class, 'create'])->name('informatives.create');
    Route::post('/informativos', [InformativeController::class, 'store'])->name('informatives.store');
    Route::get('/informativos/{informative}/edit', [InformativeController::class, 'edit'])->name('informatives.edit');
    Route::put('/informativos/{informative}', [InformativeController::class, 'update'])->name('informatives.update');
    Route::get('/informativos/{informative}', [InformativeController::class, 'show'])->name('informatives.show');
    Route::delete('/informativos/{informative}', [InformativeController::class, 'destroy'])->name('informatives.destroy');

    Route::get('/tipos-informativos', [InformativeTypeController::class, 'index'])->name('informative-types.index');
    Route::get('/tipos-informativos/create', [InformativeTypeController::class, 'create'])->name('informative-types.create');
    Route::post('/tipos-informativos', [InformativeTypeController::class, 'store'])->name('informative-types.store');
    Route::get('/tipos-informativos/{informativeType}/edit', [InformativeTypeController::class, 'edit'])->name('informative-types.edit');
    Route::put('/tipos-informativos/{informativeType}', [InformativeTypeController::class, 'update'])->name('informative-types.update');
    Route::get('/tipos-informativos/{informativeType}', [InformativeTypeController::class, 'show'])->name('informative-types.show');
    Route::delete('/tipos-informativos/{informativeType}', [InformativeTypeController::class, 'destroy'])->name('informative-types.destroy');

    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::get('/faqs/create', [FaqController::class, 'create'])->name('faqs.create');
    Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
    Route::get('/faqs/{faq}/edit', [FaqController::class, 'edit'])->name('faqs.edit');
    Route::put('/faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
    Route::get('/faqs/{faq}', [FaqController::class, 'show'])->name('faqs.show');
    Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');
});
