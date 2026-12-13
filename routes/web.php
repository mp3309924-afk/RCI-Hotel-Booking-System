<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ReceptionistManagementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomInventoryController;
use App\Http\Controllers\RoomPriceController;
use App\Services\PrivateJsonStore;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', function (PrivateJsonStore $store) {
    return view('customer', [
        'roomPrices' => $store->read('room-prices.json'),
    ]);
})->name('customer.home');

Route::post('/booking', [BookingController::class, 'store'])
    ->name('booking.store');
Route::post('/reservations/track', [ReservationController::class, 'track'])
    ->name('reservations.track');

Route::middleware(['staff.role:admin'])->group(function () {
    Route::get('/admin', function () {
        return view('admin');
    })->name('admin.dashboard');

    Route::get('/admin/reservations', [ReservationController::class, 'adminIndex'])
        ->name('admin.reservations.index');
    Route::patch('/admin/reservations/{reservationId}/status', [ReservationController::class, 'updateAdminStatus'])
        ->name('admin.reservations.status');
    Route::delete('/admin/reservations/{reservationId}', [ReservationController::class, 'destroy'])
        ->name('admin.reservations.destroy');

    Route::get('/admin/room-prices', [RoomPriceController::class, 'index'])
        ->name('admin.room-prices.index');
    Route::put('/admin/room-prices', [RoomPriceController::class, 'update'])
        ->name('admin.room-prices.update');
    Route::put('/admin/room-inventory', [RoomInventoryController::class, 'update'])
        ->name('admin.room-inventory.update');

    Route::get('/admin/receptionists', [ReceptionistManagementController::class, 'index'])
        ->name('admin.receptionists.index');
    Route::post('/admin/receptionists', [ReceptionistManagementController::class, 'store'])
        ->name('admin.receptionists.store');
    Route::delete('/admin/receptionists/{username}', [ReceptionistManagementController::class, 'destroy'])
        ->name('admin.receptionists.destroy');

    Route::get('/admin/reports', [ReportController::class, 'index'])
        ->name('admin.reports.index');
});

Route::middleware(['staff.role:receptionist'])->group(function () {
    Route::get('/receptionist', function () {
        return view('receptionist');
    })->name('receptionist.dashboard');

    Route::get('/receptionist/reservations', [ReservationController::class, 'receptionistIndex'])
        ->name('receptionist.reservations.index');
    Route::get('/receptionist/reservations/create', [ReservationController::class, 'create'])
        ->name('receptionist.reservations.create');
    Route::post('/receptionist/reservations', [ReservationController::class, 'storeForReceptionist'])
        ->name('receptionist.reservations.store');
    Route::patch('/receptionist/reservations/{reservationId}/status', [ReservationController::class, 'updateReceptionistStatus'])
        ->name('receptionist.reservations.status');
});
