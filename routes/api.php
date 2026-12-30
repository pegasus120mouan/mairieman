<?php

use App\Http\Controllers\Api\PublicQueueController;
use Illuminate\Support\Facades\Route;

Route::get('/services', [PublicQueueController::class, 'services']);
Route::post('/tickets', [PublicQueueController::class, 'store'])->middleware('throttle:20,1');
Route::get('/tickets/{token}', [PublicQueueController::class, 'show']);
