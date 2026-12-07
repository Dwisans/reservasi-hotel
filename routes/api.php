<?php

use App\Http\Controllers\Public\AvailabilityController;
use Illuminate\Support\Facades\Route;

/*
| Endpoint JSON (docs/KONTRAK-ROUTING.md §7).
| Webhook gateway ditambahkan pada Fase 3.
*/

Route::get('/availability', [AvailabilityController::class, 'check'])->name('api.availability');
