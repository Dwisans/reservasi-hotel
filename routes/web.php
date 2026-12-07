<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RoomController;
use Illuminate\Support\Facades\Route;

/*
| Route web (hanya Backend yang mengedit — docs/KONTRAK-ROUTING.md §0).
| Nama route wajib sama dengan kontrak; Blade memakai route('...').
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/{roomType:slug}', [RoomController::class, 'show'])->name('rooms.show');

Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
