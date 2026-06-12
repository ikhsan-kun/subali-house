<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\AccessController;
use App\Http\Controllers\IoTController;
use App\Http\Controllers\FaceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;

/*
|--------------------------------------------------------------------------
| Frontend Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/kamar', [FrontendController::class, 'rooms'])->name('rooms');
Route::get('/kamar/{room}', [FrontendController::class, 'roomDetail'])->name('room.detail');
Route::get('/tentang', [FrontendController::class, 'about'])->name('about');
Route::get('/kontak', [FrontendController::class, 'contact'])->name('contact');
Route::post('/kontak', [FrontendController::class, 'submitContact'])->name('contact.submit');

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/

Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [RegisterController::class, 'register']);

/*
|--------------------------------------------------------------------------
| Booking Routes
|--------------------------------------------------------------------------
*/

Route::prefix('booking')->name('booking.')->middleware('auth')->group(function () {
    Route::get('/', [BookingController::class, 'create'])->name('create');
    Route::post('/', [BookingController::class, 'store'])->name('store');
    Route::get('/success/{id}', [BookingController::class, 'success'])->name('success');
    Route::get('/history', [BookingController::class, 'history'])->name('history');
});

/*
|--------------------------------------------------------------------------
| Payment Routes
|--------------------------------------------------------------------------
*/

Route::prefix('payment')->name('payment.')->group(function () {
    // Route spesifik harus di atas wildcard /{booking}
    Route::get('/callback', [PaymentController::class, 'callback'])->name('callback');
    Route::post('/notification', [PaymentController::class, 'notification'])->name('notification');
    Route::post('/success', [PaymentController::class, 'handleSnapSuccess'])->name('snap-success');
    Route::get('/check-status/{booking}', [PaymentController::class, 'checkStatus'])->middleware('auth')->name('check-status');

    // Confirmation routes — butuh auth
    Route::get('/confirmation/{booking}', [PaymentController::class, 'confirmation'])->middleware('auth')->name('confirmation');
    Route::post('/confirmation/{booking}', [PaymentController::class, 'confirmation'])->middleware('auth')->name('confirmation.store');

    // Wildcard route harus paling bawah
    Route::get('/{booking}', [PaymentController::class, 'show'])->name('show');
    Route::post('/{booking}/snap-token', [PaymentController::class, 'getSnapToken'])->name('snap-token');
});

/*
|--------------------------------------------------------------------------
| Face Routes
|--------------------------------------------------------------------------
*/

Route::prefix('face')->name('face.')->middleware('auth')->group(function () {
    Route::get('/register', [FaceController::class, 'register'])->name('register');
    Route::post('/register', [FaceController::class, 'storeFace'])->name('store');
    Route::post('/verify', [FaceController::class, 'verify'])->name('verify');
    Route::get('/verify-page', [FaceController::class, 'verifyPage'])->name('verify-page');
    Route::post('/capture', [FaceController::class, 'capture'])->name('capture');
});

/*
|--------------------------------------------------------------------------
| Access Routes
|--------------------------------------------------------------------------
*/

Route::prefix('access')->name('access.')->group(function () {
    Route::get('/', [AccessController::class, 'index'])->name('index');
    Route::post('/verify', [AccessController::class, 'verify'])->name('verify');
    Route::get('/logs', [AccessController::class, 'logs'])->name('logs');
    Route::get('/logs/export', [AccessController::class, 'exportLogs'])->name('logs.export');
});

/*
|--------------------------------------------------------------------------
| IoT API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('api/iot')->name('api.iot.')->group(function () {
    Route::get('/status', [IoTController::class, 'status'])->name('status');
    Route::post('/verify', [IoTController::class, 'verifyAccess'])->name('verify');
    Route::post('/verify-face', [IoTController::class, 'verifyAccessByFace'])->name('verify-face');
    Route::post('/unlock', [IoTController::class, 'unlock'])->name('unlock');
    Route::post('/lock', [IoTController::class, 'lock'])->name('lock');
    Route::post('/heartbeat', [IoTController::class, 'heartbeat'])->name('heartbeat');
    Route::post('/log', [IoTController::class, 'logAccess'])->name('log');
    Route::post('/presence', [IoTController::class, 'presence'])->name('presence');
    Route::get('/config', [IoTController::class, 'getConfig'])->name('config');
    Route::post('/check-room', [IoTController::class, 'checkRoom'])->name('check-room');
});

/*
|--------------------------------------------------------------------------
| User Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'userDashboard'])->name('user.dashboard');

    Route::get('/profile', [TenantController::class, 'profile'])->name('profile');
    Route::put('/profile', [TenantController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/photo', [TenantController::class, 'updatePhoto'])->name('profile.photo');
    Route::post('/profile/rfid', [TenantController::class, 'updateRfid'])->name('profile.rfid');
    Route::put('/profile/password', [TenantController::class, 'updatePassword'])->name('profile.password');

    Route::get('/my-bookings', [BookingController::class, 'myBookings'])->name('my.bookings');
    Route::get('/my-bookings/{booking}', [BookingController::class, 'bookingDetail'])->name('my.booking.detail');
    Route::post('/my-bookings/{booking}/extend', [BookingController::class, 'extendBooking'])->name('my.booking.extend');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'adminDashboard'])->name('dashboard');

    Route::resource('/rooms', RoomController::class);
    Route::post('/rooms/bulk-create', [RoomController::class, 'bulkCreate'])->name('rooms.bulk-create');
    Route::post('/rooms/{room}/toggle-status', [RoomController::class, 'toggleStatus'])->name('rooms.toggle-status');

    Route::resource('/tenants', TenantController::class);
    Route::get('/tenants/{tenant}/access-logs', [TenantController::class, 'accessLogs'])->name('tenants.access-logs');
    Route::post('/tenants/{tenant}/reset-rfid', [TenantController::class, 'resetRfid'])->name('tenants.reset-rfid');
    Route::post('/tenants/{tenant}/reset-face', [TenantController::class, 'resetFace'])->name('tenants.reset-face');
    Route::post('/tenants/{tenant}/register-rfid', [TenantController::class, 'registerRfid'])->name('tenants.register-rfid');
    Route::post('/tenants/{tenant}/assign-room', [TenantController::class, 'assignRoom'])->name('tenants.assign-room');
    Route::get('/tenants/export', [TenantController::class, 'export'])->name('tenants.export');

    Route::resource('/bookings', BookingController::class)->only(['index', 'show', 'destroy']);
    Route::post('/bookings/{booking}/approve', [BookingController::class, 'approve'])->name('bookings.approve');
    Route::post('/bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/assign-rfid', [BookingController::class, 'assignRfid'])->name('bookings.assign-rfid');
    Route::post('/sync-payment-status', [BookingController::class, 'syncPaymentStatus'])->name('sync-payment-status');

    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('/{payment}', [PaymentController::class, 'showPayment'])->name('show');
        Route::post('/{payment}/confirm', [PaymentController::class, 'confirm'])->name('confirm');
        Route::post('/{payment}/reject', [PaymentController::class, 'reject'])->name('reject');
    });

    Route::get('/access-logs', [AccessController::class, 'adminIndex'])->name('access-logs.index');
    Route::get('/access-logs/{log}', [AccessController::class, 'show'])->name('access-logs.show');
    Route::get('/access-logs/export', [AccessController::class, 'export'])->name('access-logs.export');
    Route::get('/access-statistics', [AccessController::class, 'statistics'])->name('access-statistics');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('/reports/occupancy', [ReportController::class, 'occupancy'])->name('reports.occupancy');
    Route::get('/reports/access', [ReportController::class, 'access'])->name('reports.access');
    Route::post('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/faces', [FaceController::class, 'index'])->name('faces.index');
    Route::get('/faces/{tenant}', [FaceController::class, 'manage'])->name('faces.manage');
    Route::post('/faces/{tenant}/retrain', [FaceController::class, 'retrain'])->name('faces.retrain');
    Route::post('/faces/{tenant}/destroy', [FaceController::class, 'destroyFace'])->name('faces.destroy');
    Route::post('/faces/test', [FaceController::class, 'testRecognition'])->name('faces.test');
    Route::post('/faces/detect', [FaceController::class, 'detectFace'])->name('faces.detect');

    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
});

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('api/v1')->name('api.v1.')->group(function () {
    Route::get('/rooms', [RoomController::class, 'apiIndex'])->name('rooms');
    Route::get('/rooms/{room}/availability', [RoomController::class, 'checkAvailability'])->name('rooms.availability');
    Route::post('/bookings', [BookingController::class, 'apiStore'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'apiShow'])->name('bookings.show');
});

/*
|--------------------------------------------------------------------------
| Extra Routes
|--------------------------------------------------------------------------
*/

Route::get('forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');

// Route::get/post 'payment/{booking}' dihapus — sudah di-cover oleh group prefix payment di atas

Route::get('my/bookings', [BookingController::class, 'userHistory'])->name('user.bookings');

Route::get('/booking/success/{booking}', [App\Http\Controllers\BookingController::class, 'success'])
    ->name('booking.success');

Route::fallback(function () {
    return view('errors.404');
});