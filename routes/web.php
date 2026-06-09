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
use App\Http\Controllers\AdminController;

// ============================================
// AUTH ROUTES
// ============================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::view('/register', 'auth.register')->name('register');
    Route::get('/forgot-password', [ProfileController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [ProfileController::class, 'forgotPassword'])->name('password.email');
    Route::get('/reset-password/{token}', [ProfileController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [ProfileController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ============================================
// PROTECTED ROUTES
// ============================================
Route::middleware(['oracle.auth'])->group(function () {

    Route::get('/', function () { return redirect()->route('dashboard'); });
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Projects
    Route::prefix('projects')->name('projects.')->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('/create', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::get('/overview', [ProjectController::class, 'overview'])->name('overview');
        Route::get('/planning', [ProjectController::class, 'planning'])->name('planning');
        Route::get('/planning/create', [ProjectController::class, 'createPlanning'])->name('planning.create');
        Route::post('/planning', [ProjectController::class, 'storePlanning'])->name('planning.store');
        Route::get('/planning/{pid}/edit', [ProjectController::class, 'editPlanning'])->name('planning.edit');
        Route::put('/planning/{pid}', [ProjectController::class, 'updatePlanning'])->name('planning.update');
        Route::delete('/planning/{pid}', [ProjectController::class, 'deletePlanning'])->name('planning.delete');
        Route::get('/ajax/planning-items', [ProjectController::class, 'ajaxPlanningItems'])->name('ajax.planning-items');
        Route::get('/ajax/planning-processes', [ProjectController::class, 'ajaxPlanningProcesses'])->name('ajax.planning-processes');
        Route::get('/workorders', [ProjectController::class, 'workorders'])->name('workorders');
        Route::get('/report', [ProjectController::class, 'projectReport'])->name('report');

        // Static sub-routes (before wildcard {id})
        Route::get('/planning/{pid}/overview', [ProjectController::class, 'planningOverview'])->name('planning-overview');
        Route::patch('/planning/{pid}/items', [ProjectController::class, 'updatePlannedItems'])->name('planning-items.update');
        Route::get('/workorder/{wid}', [ProjectController::class, 'workOrderDetail'])->name('workorder-detail');

        // Project detail sub-pages
        Route::get('/{id}', [ProjectController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [ProjectController::class, 'edit'])->name('edit');
        Route::put('/{id}', [ProjectController::class, 'update'])->name('update');
        Route::patch('/{id}/status', [ProjectController::class, 'updateStatus'])->name('status');
        Route::get('/{id}/detail', [ProjectController::class, 'projectDetail'])->name('detail');
        Route::get('/{id}/sub-items', [ProjectController::class, 'subItems'])->name('sub-items');
        Route::post('/{id}/sub-items', [ProjectController::class, 'storeSubItem'])->name('sub-items.store');
        Route::get('/{id}/comments', [ProjectController::class, 'comments'])->name('comments');
        Route::post('/{id}/comments', [ProjectController::class, 'addComment'])->name('comments.add');
        Route::get('/{id}/calculations', [ProjectController::class, 'calculations'])->name('calculations');
        Route::post('/{id}/calculations', [ProjectController::class, 'storeCalculation'])->name('calculations.store');
        Route::get('/{id}/material', [ProjectController::class, 'material'])->name('material');
        Route::get('/{id}/purchase', [ProjectController::class, 'purchase'])->name('purchase');
        Route::get('/{id}/complaints', [ProjectController::class, 'projectComplaints'])->name('complaints.project');
        Route::get('/{id}/workorders', [ProjectController::class, 'projectWorkOrders'])->name('workorders.project');
        Route::get('/{id}/files', [ProjectController::class, 'files'])->name('files');
        Route::get('/{id}/status-manage', [ProjectController::class, 'projectStatus'])->name('status-manage');
    });

    // Machines
    Route::prefix('machines')->name('machines.')->group(function () {
        Route::get('/', [MachineController::class, 'index'])->name('index');
        Route::get('/create', [MachineController::class, 'create'])->name('create');
        Route::post('/', [MachineController::class, 'store'])->name('store');
        Route::get('/overview', [MachineController::class, 'overview'])->name('overview');
        Route::get('/maintenance', [MachineController::class, 'maintenance'])->name('maintenance');
        Route::get('/association', [MachineController::class, 'association'])->name('association');
        Route::post('/association', [MachineController::class, 'storeAssociation'])->name('association.store');
        Route::get('/fault-report', [MachineController::class, 'faultReport'])->name('fault-report');
        Route::post('/maintenance', [MachineController::class, 'storeMaintenance'])->name('maintenance.store');
        Route::get('/{id}', [MachineController::class, 'show'])->name('show');
        Route::get('/{id}/detail', [MachineController::class, 'machineDetail'])->name('detail');
        Route::get('/{id}/update', [MachineController::class, 'machineUpdate'])->name('update');
        Route::put('/{id}/update', [MachineController::class, 'updateMachine'])->name('update.save');
        Route::get('/{id}/mold', [MachineController::class, 'machineMold'])->name('mold');
        Route::post('/{id}/mold', [MachineController::class, 'storeMachineMold'])->name('mold.store');
        Route::get('/{id}/products', [MachineController::class, 'machineProducts'])->name('products');
    });

    // Molds
    Route::prefix('molds')->name('molds.')->group(function () {
        Route::get('/', [MoldController::class, 'index'])->name('index');
        Route::get('/create', [MoldController::class, 'create'])->name('create');
        Route::post('/', [MoldController::class, 'store'])->name('store');
        Route::get('/overview', [MoldController::class, 'overview'])->name('overview');
        Route::get('/production', [MoldController::class, 'production'])->name('production');
        Route::get('/{id}', [MoldController::class, 'show'])->name('show');
        Route::get('/{id}/detail', [MoldController::class, 'moldDetail'])->name('detail');
        Route::get('/{id}/update', [MoldController::class, 'moldUpdate'])->name('update');
        Route::put('/{id}/update', [MoldController::class, 'updateMold'])->name('update.save');
        Route::get('/{id}/sub-molds', [MoldController::class, 'subMolds'])->name('sub-molds');
        Route::post('/{id}/sub-molds', [MoldController::class, 'storeSubMold'])->name('sub-molds.store');
        Route::get('/{id}/machine', [MoldController::class, 'moldMachine'])->name('machine');
        Route::get('/{id}/products', [MoldController::class, 'moldProducts'])->name('products');
        Route::get('/{id}/projects', [MoldController::class, 'moldProjects'])->name('projects');
    });

    // Products
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('/overview', [ProductController::class, 'overview'])->name('overview');
        Route::get('/qr', [ProductController::class, 'qr'])->name('qr');
        Route::get('/{id}', [ProductController::class, 'show'])->name('show');
        Route::get('/{id}/detail', [ProductController::class, 'productDetail'])->name('detail');
        Route::get('/{id}/update', [ProductController::class, 'productUpdate'])->name('update');
        Route::put('/{id}/update', [ProductController::class, 'updateProduct'])->name('update.save');
        Route::get('/{id}/sub-products', [ProductController::class, 'subProducts'])->name('sub-products');
        Route::post('/{id}/sub-products', [ProductController::class, 'storeSubProduct'])->name('sub-products.store');
        Route::get('/{id}/molds', [ProductController::class, 'productMolds'])->name('molds');
    });

    // Production
    Route::prefix('production')->name('production.')->group(function () {
        Route::get('/', [ProductionController::class, 'index'])->name('index');
        Route::get('/activity', [ProductionController::class, 'activity'])->name('activity');
        Route::get('/completion', [ProductionController::class, 'completion'])->name('completion');
        Route::get('/machine-activity/{machineId}', [ProductionController::class, 'machineActivity'])->name('machine-activity');
        Route::get('/planning', [ProductionController::class, 'planning'])->name('planning');
    });

    // HR
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', [HRController::class, 'index'])->name('index');
        Route::get('/employees', [HRController::class, 'employees'])->name('employees');
        Route::get('/attendance', [HRController::class, 'attendance'])->name('attendance');
        Route::get('/leaves', [HRController::class, 'leaves'])->name('leaves');
        Route::get('/recruitment', [HRController::class, 'recruitment'])->name('recruitment');

        // Employee detail
        Route::get('/employee/{empId}', [HRController::class, 'employeeDetail'])->name('employee.detail');
        Route::get('/employee/{empId}/leaves', [HRController::class, 'employeeLeaves'])->name('employee.leaves');
        Route::get('/employee/{empId}/loans', [HRController::class, 'employeeLoans'])->name('employee.loans');
        Route::get('/employee/{empId}/overtime', [HRController::class, 'employeeOvertime'])->name('employee.overtime');
        Route::get('/employee/{empId}/projects', [HRController::class, 'employeeProjects'])->name('employee.projects');
        Route::get('/employee/{empId}/attendance', [HRController::class, 'employeeAttendance'])->name('employee.attendance');
        Route::get('/employee/{empId}/comments', [HRController::class, 'employeeComments'])->name('employee.comments');
        Route::post('/employee/{empId}/comments', [HRController::class, 'storeEmployeeComment'])->name('employee.comments.store');
        Route::get('/employee/{empId}/files', [HRController::class, 'employeeFiles'])->name('employee.files');
        Route::post('/employee/{empId}/files', [HRController::class, 'storeEmployeeFile'])->name('employee.files.store');
        Route::get('/employee/{empId}/jd', [HRController::class, 'employeeJD'])->name('employee.jd');
        Route::post('/employee/{empId}/jd', [HRController::class, 'storeEmployeeJD'])->name('employee.jd.store');
        Route::get('/employee/{empId}/rating', [HRController::class, 'employeeRating'])->name('employee.rating');
        Route::post('/employee/{empId}/rating', [HRController::class, 'storeEmployeeRating'])->name('employee.rating.store');
        Route::get('/employee/{empId}/locations', [HRController::class, 'employeeLocations'])->name('employee.locations');
    });

    // Quality
    Route::prefix('quality')->name('quality.')->group(function () {
        Route::get('/', [QualityController::class, 'index'])->name('index');
        Route::get('/parameters', [QualityController::class, 'parameters'])->name('parameters');
        Route::get('/reports', [QualityController::class, 'reports'])->name('reports');
        Route::get('/order-report', [QualityController::class, 'orderReport'])->name('order-report');
        Route::get('/date-report', [QualityController::class, 'dateReport'])->name('date-report');
        Route::get('/qc-items', [QualityController::class, 'qcItems'])->name('qc-items');
    });

    // Complaints
    Route::prefix('complaints')->name('complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index');
        Route::get('/create', [ComplaintController::class, 'create'])->name('create');
        Route::post('/', [ComplaintController::class, 'store'])->name('store');
        Route::get('/types', [ComplaintController::class, 'types'])->name('types');
        Route::post('/types', [ComplaintController::class, 'storeType'])->name('types.store');
        Route::get('/{id}', [ComplaintController::class, 'show'])->name('show');
        Route::patch('/{id}/status', [ComplaintController::class, 'updateStatus'])->name('status');
    });

    // Shipment
    Route::prefix('shipment')->name('shipment.')->group(function () {
        Route::get('/', [ShipmentController::class, 'index'])->name('index');
        Route::get('/reports', [ShipmentController::class, 'reports'])->name('reports');
        Route::get('/detail/{orderNo}', [ShipmentController::class, 'shipmentDetail'])->name('detail');
        Route::get('/department-detail/{orderNo}/{deptId}', [ShipmentController::class, 'deptShipmentDetail'])->name('dept-detail');
    });

    // Work Order actions
    Route::post('/workorder/{id}/approve', [App\Http\Controllers\ProjectController::class, 'approveWorkOrder'])->name('workorder.approve');
    Route::post('/workorder/{id}/cancel', [App\Http\Controllers\ProjectController::class, 'cancelWorkOrder'])->name('workorder.cancel');
    Route::post('/workorder/{id}/close', [App\Http\Controllers\ProjectController::class, 'closeWorkOrder'])->name('workorder.close');

    // Complaint actions
    Route::post('/complaints/{id}/approve', [App\Http\Controllers\ComplaintController::class, 'approveComplaint'])->name('complaints.approve');
    Route::post('/complaints/{id}/cancel', [App\Http\Controllers\ComplaintController::class, 'cancelComplaint'])->name('complaints.cancel');
    Route::post('/complaints/{id}/close', [App\Http\Controllers\ComplaintController::class, 'closeComplaint'])->name('complaints.close');

    // Activity
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');
    Route::get('/activity/{userId}', [ActivityController::class, 'personActivity'])->name('activity.person');
    Route::post('/activity', [App\Http\Controllers\ActivityController::class, 'storeActivity'])->name('activity.store');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Admin
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{userId}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{userId}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/users/{userId}/roles', [AdminController::class, 'userRoles'])->name('users.roles');
        Route::post('/users/{userId}/roles', [AdminController::class, 'updateUserRoles'])->name('users.roles.update');
        Route::get('/users/{userId}/dept-roles', [AdminController::class, 'departmentRoles'])->name('users.dept-roles');
        Route::post('/users/{userId}/dept-roles', [AdminController::class, 'updateDepartmentRoles'])->name('users.dept-roles.update');
        Route::get('/user-types', [AdminController::class, 'userTypes'])->name('user-types');
        Route::post('/user-types', [AdminController::class, 'storeUserType'])->name('user-types.store');
        Route::get('/suggestions', [AdminController::class, 'suggestions'])->name('suggestions');
        Route::post('/suggestions', [AdminController::class, 'storeSuggestion'])->name('suggestions.store');
        Route::delete('/suggestions/{id}', [AdminController::class, 'deleteSuggestion'])->name('suggestions.delete');
        Route::get('/news', [AdminController::class, 'news'])->name('news');
        Route::post('/news', [AdminController::class, 'storeNews'])->name('news.store');
    });

    // Stock
    Route::get('/stock', [App\Http\Controllers\ProductionController::class, 'stockList'])->name('stock.index');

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
