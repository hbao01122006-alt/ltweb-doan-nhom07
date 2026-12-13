<?php

use App\Http\Controllers\Api\RoomApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/dang-nhap', [RoomApiController::class, 'login'])->middleware('throttle:10,1,api-login');
    Route::get('/phong', [RoomApiController::class, 'index']);
    Route::get('/phong/{phong}', [RoomApiController::class, 'show'])->name('api.rooms.show');
    Route::middleware(['auth:sanctum', 'active.account', 'throttle:30,1,api-booking'])->post('/dat-phong', [RoomApiController::class, 'storeBooking']);
});
