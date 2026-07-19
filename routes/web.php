<?php

use App\Http\Controllers\ResearchWorksController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('pesquisas', [ResearchWorksController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('research.works');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
