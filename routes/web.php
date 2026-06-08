<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\MoldController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\HRController;
use App\Http\Controllers\QualityController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ProfileController;

// ============================================
// AUTH ROUTES
// ============================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::view('/register', 'auth.register')->name('register');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ============================================
// PROTECTED ROUTES
// ============================================
Route::middleware(['oracle.auth'])->group(function () {

    // Default route -> dashboard
    Route::get('/', function () { return redirect()->route('dashboard'); });

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Projects
    Route::prefix('projects')->name('projects.')->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('/create', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::get('/overview', [ProjectController::class, 'overview'])->name('overview');
        Route::get('/planning', [ProjectController::class, 'planning'])->name('planning');
        Route::get('/workorders', [ProjectController::class, 'workorders'])->name('workorders');
        Route::get('/{id}', [ProjectController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [ProjectController::class, 'edit'])->name('edit');
        Route::put('/{id}', [ProjectController::class, 'update'])->name('update');
        Route::patch('/{id}/status', [ProjectController::class, 'updateStatus'])->name('status');
        Route::post('/{id}/comments', [ProjectController::class, 'addComment'])->name('comments.add');
    });

    // Machines
    Route::prefix('machines')->name('machines.')->group(function () {
        Route::get('/', [MachineController::class, 'index'])->name('index');
        Route::get('/create', [MachineController::class, 'create'])->name('create');
        Route::post('/', [MachineController::class, 'store'])->name('store');
        Route::get('/overview', [MachineController::class, 'overview'])->name('overview');
        Route::get('/maintenance', [MachineController::class, 'maintenance'])->name('maintenance');
        Route::get('/{id}', [MachineController::class, 'show'])->name('show');
    });

    // Molds
    Route::prefix('molds')->name('molds.')->group(function () {
        Route::get('/', [MoldController::class, 'index'])->name('index');
        Route::get('/create', [MoldController::class, 'create'])->name('create');
        Route::post('/', [MoldController::class, 'store'])->name('store');
        Route::get('/overview', [MoldController::class, 'overview'])->name('overview');
        Route::get('/production', [MoldController::class, 'production'])->name('production');
        Route::get('/{id}', [MoldController::class, 'show'])->name('show');
    });

    // Products
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('/overview', [ProductController::class, 'overview'])->name('overview');
        Route::get('/qr', [ProductController::class, 'qr'])->name('qr');
        Route::get('/{id}', [ProductController::class, 'show'])->name('show');
    });

    // Production
    Route::prefix('production')->name('production.')->group(function () {
        Route::get('/', [ProductionController::class, 'index'])->name('index');
        Route::get('/activity', [ProductionController::class, 'activity'])->name('activity');
        Route::get('/completion', [ProductionController::class, 'completion'])->name('completion');
    });

    // HR
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', [HRController::class, 'index'])->name('index');
        Route::get('/employees', [HRController::class, 'employees'])->name('employees');
        Route::get('/attendance', [HRController::class, 'attendance'])->name('attendance');
        Route::get('/leaves', [HRController::class, 'leaves'])->name('leaves');
        Route::get('/recruitment', [HRController::class, 'recruitment'])->name('recruitment');
    });

    // Quality
    Route::prefix('quality')->name('quality.')->group(function () {
        Route::get('/', [QualityController::class, 'index'])->name('index');
        Route::get('/parameters', [QualityController::class, 'parameters'])->name('parameters');
        Route::get('/reports', [QualityController::class, 'reports'])->name('reports');
    });

    // Complaints
    Route::prefix('complaints')->name('complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index');
        Route::get('/create', [ComplaintController::class, 'create'])->name('create');
        Route::post('/', [ComplaintController::class, 'store'])->name('store');
        Route::get('/{id}', [ComplaintController::class, 'show'])->name('show');
        Route::patch('/{id}/status', [ComplaintController::class, 'updateStatus'])->name('status');
    });

    // Shipment
    Route::prefix('shipment')->name('shipment.')->group(function () {
        Route::get('/', [ShipmentController::class, 'index'])->name('index');
        Route::get('/reports', [ShipmentController::class, 'reports'])->name('reports');
    });

    // Activity
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

});

// ============================================
// API ROUTES (for mobile app compatibility)
// ============================================
Route::prefix('api')->name('api.')->group(function () {
    Route::post('/login', [App\Http\Controllers\ApiController::class, 'login'])->name('login');

    Route::middleware(['oracle.auth'])->group(function () {
        Route::get('/project-codes', [App\Http\Controllers\ApiController::class, 'projectCodes']);
        Route::get('/projects', [App\Http\Controllers\ApiController::class, 'projects']);
        Route::get('/departments', [App\Http\Controllers\ApiController::class, 'departments']);
        Route::get('/machines', [App\Http\Controllers\ApiController::class, 'machines']);
        Route::get('/production-orders', [App\Http\Controllers\ApiController::class, 'productionOrders']);
        Route::get('/items', [App\Http\Controllers\ApiController::class, 'items']);
        Route::get('/qr-item', [App\Http\Controllers\ApiController::class, 'qrItem']);
        Route::post('/quality-result', [App\Http\Controllers\ApiController::class, 'insertQualityResult']);
        Route::get('/complaints', [App\Http\Controllers\ApiController::class, 'complaints']);
        Route::get('/notifications', [App\Http\Controllers\ApiController::class, 'notifications']);
        Route::post('/suggestions', [App\Http\Controllers\ApiController::class, 'addSuggestion']);
    });
});
