<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ModalityController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('index');
})->name('home');

Route::post('/contacto', [ContactRequestController::class, 'store'])->name('contact.store');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active.user', 'super.admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperAdminController::class, 'index'])->name('index');
    Route::post('/sucursales', [SuperAdminController::class, 'storeSucursal'])->name('sucursales.store');
    Route::patch('/sucursales/{sucursal}/toggle', [SuperAdminController::class, 'toggleSucursal'])->name('sucursales.toggle');
    Route::post('/admins', [SuperAdminController::class, 'storeAdmin'])->name('admins.store');
    Route::patch('/admins/{user}/toggle', [SuperAdminController::class, 'toggleAdmin'])->name('admins.toggle');
});

Route::middleware(['auth', 'active.user'])->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/data', [DashboardController::class, 'data'])->name('dashboard.data');
    Route::get('/calendar-preview', [PaymentController::class, 'calendarPreview'])->name('dashboard.calendar.preview');

    Route::post('/students', [StudentController::class, 'store'])->name('dashboard.students.store');
    Route::put('/students/{student}', [StudentController::class, 'update'])->name('dashboard.students.update');
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('dashboard.students.destroy');

    Route::post('/modalities', [ModalityController::class, 'store'])->name('dashboard.modalities.store');
    Route::put('/modalities/{modality}', [ModalityController::class, 'update'])->name('dashboard.modalities.update');
    Route::delete('/modalities/{modality}', [ModalityController::class, 'destroy'])->name('dashboard.modalities.destroy');

    Route::post('/students/{student}/charges', [PaymentController::class, 'storeCharge'])->name('dashboard.charges.store');
    Route::put('/charges/{payment}', [PaymentController::class, 'updateCharge'])->name('dashboard.charges.update');
    Route::post('/students/{student}/pay', [PaymentController::class, 'pay'])->name('dashboard.payments.pay');
    Route::post('/students/{student}/remind', [PaymentController::class, 'remind'])->name('dashboard.payments.remind');

    Route::get('/export/{type}', [ExportController::class, 'export'])->name('dashboard.export');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('dashboard.notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('dashboard.notifications.readAll');

    Route::put('/settings', [SettingsController::class, 'updateSettings'])->name('dashboard.settings.update');
    Route::post('/users', [SettingsController::class, 'storeUser'])->name('dashboard.users.store');
    Route::put('/users/{user}', [SettingsController::class, 'updateUser'])->name('dashboard.users.update');
    Route::delete('/users/{user}', [SettingsController::class, 'destroyUser'])->name('dashboard.users.destroy');
    Route::put('/permissions', [SettingsController::class, 'updatePermissions'])->name('dashboard.permissions.update');
});
