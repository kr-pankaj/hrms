<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TenantController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::prefix('v1')->group(function () {
    
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    // Tenant management routes (for superadmin)
    Route::prefix('tenants')->group(function () {
        Route::post('/', [TenantController::class, 'store']);
        Route::get('/', [TenantController::class, 'index']);
        Route::get('{tenant}', [TenantController::class, 'show']);
    });

});

// Protected routes (authentication required)
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('logout-all', [AuthController::class, 'logoutAll']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
    });

    // User profile routes
    Route::get('user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user()->load('roles', 'permissions', 'department', 'designation')
        ]);
    });

});

// Tenant-specific routes (will be added in tenant.php)
// These routes will be automatically scoped to the current tenant


// Import additional controllers
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\DesignationController;
use App\Http\Controllers\Api\RoleController;

// Protected routes (authentication required)
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    
    // Employee Management Routes
    Route::prefix('employees')->group(function () {
        Route::get('/', [EmployeeController::class, 'index']);
        Route::post('/', [EmployeeController::class, 'store']);
        Route::get('/stats', [EmployeeController::class, 'stats']);
        Route::get('/profile', [EmployeeController::class, 'profile']);
        Route::put('/profile', [EmployeeController::class, 'updateProfile']);
        Route::post('/import', [EmployeeController::class, 'import']);
        Route::get('/export', [EmployeeController::class, 'export']);
        Route::get('/{employee}', [EmployeeController::class, 'show']);
        Route::put('/{employee}', [EmployeeController::class, 'update']);
        Route::delete('/{employee}', [EmployeeController::class, 'destroy']);
        Route::patch('/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus']);
    });

    // Department Management Routes
    Route::prefix('departments')->group(function () {
        Route::get('/', [DepartmentController::class, 'index']);
        Route::post('/', [DepartmentController::class, 'store']);
        Route::get('/available-heads', [DepartmentController::class, 'availableHeads']);
        Route::get('/{department}', [DepartmentController::class, 'show']);
        Route::put('/{department}', [DepartmentController::class, 'update']);
        Route::delete('/{department}', [DepartmentController::class, 'destroy']);
        Route::patch('/{department}/toggle-status', [DepartmentController::class, 'toggleStatus']);
        Route::get('/{department}/employees', [DepartmentController::class, 'employees']);
        Route::get('/{department}/stats', [DepartmentController::class, 'stats']);
    });

    // Designation Management Routes
    Route::prefix('designations')->group(function () {
        Route::get('/', [DesignationController::class, 'index']);
        Route::post('/', [DesignationController::class, 'store']);
        Route::get('/hierarchy', [DesignationController::class, 'hierarchy']);
        Route::get('/department/{department}', [DesignationController::class, 'byDepartment']);
        Route::get('/{designation}', [DesignationController::class, 'show']);
        Route::put('/{designation}', [DesignationController::class, 'update']);
        Route::delete('/{designation}', [DesignationController::class, 'destroy']);
        Route::patch('/{designation}/toggle-status', [DesignationController::class, 'toggleStatus']);
        Route::get('/{designation}/employees', [DesignationController::class, 'employees']);
        Route::get('/{designation}/stats', [DesignationController::class, 'stats']);
    });

    // Role & Permission Management Routes
    Route::prefix('roles')->group(function () {
        Route::get('/', [RoleController::class, 'index']);
        Route::post('/', [RoleController::class, 'store']);
        Route::get('/permissions', [RoleController::class, 'permissions']);
        Route::get('/stats', [RoleController::class, 'stats']);
        Route::post('/assign', [RoleController::class, 'assignRole']);
        Route::post('/remove', [RoleController::class, 'removeRole']);
        Route::post('/sync', [RoleController::class, 'syncRoles']);
        Route::get('/{role}', [RoleController::class, 'show']);
        Route::put('/{role}', [RoleController::class, 'update']);
        Route::delete('/{role}', [RoleController::class, 'destroy']);
        Route::get('/users/{user}/permissions', [RoleController::class, 'userPermissions']);
    });

});


// Dashboard routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard/stats', [App\Http\Controllers\Api\DashboardController::class, 'stats']);
    Route::get('/dashboard/activities', [App\Http\Controllers\Api\DashboardController::class, 'activities']);
});

// Notification routes
Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::get('/unread-count', [App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
    Route::post('/{notification}/mark-read', [App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
    Route::post('/mark-all-read', [App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);
    Route::delete('/{notification}', [App\Http\Controllers\Api\NotificationController::class, 'destroy']);
    Route::delete('/read/all', [App\Http\Controllers\Api\NotificationController::class, 'deleteRead']);
    Route::get('/stats', [App\Http\Controllers\Api\NotificationController::class, 'stats']);
    Route::get('/recent', [App\Http\Controllers\Api\NotificationController::class, 'recent']);
});

// Announcement routes
Route::middleware('auth:sanctum')->prefix('announcements')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\AnnouncementController::class, 'index']);
    Route::post('/', [App\Http\Controllers\Api\AnnouncementController::class, 'store']);
    Route::get('/recent', [App\Http\Controllers\Api\AnnouncementController::class, 'recent']);
    Route::get('/urgent', [App\Http\Controllers\Api\AnnouncementController::class, 'urgent']);
    Route::get('/stats', [App\Http\Controllers\Api\AnnouncementController::class, 'stats']);
    Route::get('/departments', [App\Http\Controllers\Api\AnnouncementController::class, 'departments']);
    Route::get('/roles', [App\Http\Controllers\Api\AnnouncementController::class, 'roles']);
    Route::get('/{announcement}', [App\Http\Controllers\Api\AnnouncementController::class, 'show']);
    Route::put('/{announcement}', [App\Http\Controllers\Api\AnnouncementController::class, 'update']);
    Route::delete('/{announcement}', [App\Http\Controllers\Api\AnnouncementController::class, 'destroy']);
    Route::post('/{announcement}/toggle-status', [App\Http\Controllers\Api\AnnouncementController::class, 'toggleStatus']);
});

// Payroll routes
Route::middleware('auth:sanctum')->prefix('payroll')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\PayrollController::class, 'index']);
    Route::post('/generate', [App\Http\Controllers\Api\PayrollController::class, 'generate']);
    Route::get('/stats', [App\Http\Controllers\Api\PayrollController::class, 'stats']);
    Route::get('/{payroll}', [App\Http\Controllers\Api\PayrollController::class, 'show']);
    Route::put('/{payroll}', [App\Http\Controllers\Api\PayrollController::class, 'update']);
    Route::post('/{payroll}/process', [App\Http\Controllers\Api\PayrollController::class, 'process']);
    Route::post('/{payroll}/mark-paid', [App\Http\Controllers\Api\PayrollController::class, 'markAsPaid']);
    Route::get('/{payroll}/payslip', [App\Http\Controllers\Api\PayrollController::class, 'generatePayslip']);
});

// Asset routes
Route::middleware('auth:sanctum')->prefix('assets')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\AssetController::class, 'index']);
    Route::post('/', [App\Http\Controllers\Api\AssetController::class, 'store']);
    Route::get('/categories', [App\Http\Controllers\Api\AssetController::class, 'categories']);
    Route::get('/stats', [App\Http\Controllers\Api\AssetController::class, 'stats']);
    Route::get('/warranty-expiring', [App\Http\Controllers\Api\AssetController::class, 'warrantyExpiring']);
    Route::get('/{asset}', [App\Http\Controllers\Api\AssetController::class, 'show']);
    Route::put('/{asset}', [App\Http\Controllers\Api\AssetController::class, 'update']);
    Route::delete('/{asset}', [App\Http\Controllers\Api\AssetController::class, 'destroy']);
    Route::post('/{asset}/assign', [App\Http\Controllers\Api\AssetController::class, 'assign']);
    Route::post('/{asset}/return', [App\Http\Controllers\Api\AssetController::class, 'returnAsset']);
    Route::get('/{asset}/assignments', [App\Http\Controllers\Api\AssetController::class, 'assignments']);
    Route::post('/{asset}/update-status', [App\Http\Controllers\Api\AssetController::class, 'updateStatus']);
});

// User asset routes
Route::middleware('auth:sanctum')->get('/users/{user}/assets', [App\Http\Controllers\Api\AssetController::class, 'userAssets']);

// API Documentation routes
Route::prefix('docs')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\DocumentationController::class, 'index']);
    Route::get('/status', [App\Http\Controllers\Api\DocumentationController::class, 'status']);
    Route::get('/examples', [App\Http\Controllers\Api\DocumentationController::class, 'examples']);
});


// SuperAdmin routes for SaaS management
Route::middleware('auth:sanctum')->prefix('superadmin')->group(function () {
    Route::get('/overview', [App\Http\Controllers\Api\SuperAdminController::class, 'overview']);
    
    // Tenant management
    Route::get('/tenants', [App\Http\Controllers\Api\SuperAdminController::class, 'tenants']);
    Route::post('/tenants', [App\Http\Controllers\Api\SuperAdminController::class, 'createTenant']);
    Route::put('/tenants/{tenant}', [App\Http\Controllers\Api\SuperAdminController::class, 'updateTenant']);
    Route::delete('/tenants/{tenant}', [App\Http\Controllers\Api\SuperAdminController::class, 'deleteTenant']);
    
    // Plan management
    Route::get('/plans', [App\Http\Controllers\Api\SuperAdminController::class, 'plans']);
    Route::post('/plans', [App\Http\Controllers\Api\SuperAdminController::class, 'createPlan']);
    Route::put('/plans/{plan}', [App\Http\Controllers\Api\SuperAdminController::class, 'updatePlan']);
    
    // Subscription management
    Route::get('/subscriptions', [App\Http\Controllers\Api\SuperAdminController::class, 'subscriptions']);
});

// Public plan routes (for pricing page)
Route::get('/plans', [App\Http\Controllers\Api\SuperAdminController::class, 'plans']);

// Subscription routes for tenants
Route::middleware('auth:sanctum')->prefix('subscription')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\SubscriptionController::class, 'index']);
    Route::post('/subscribe', [App\Http\Controllers\Api\SubscriptionController::class, 'subscribe']);
    Route::post('/cancel', [App\Http\Controllers\Api\SubscriptionController::class, 'cancel']);
    Route::post('/resume', [App\Http\Controllers\Api\SubscriptionController::class, 'resume']);
    Route::get('/invoices', [App\Http\Controllers\Api\SubscriptionController::class, 'invoices']);
});

