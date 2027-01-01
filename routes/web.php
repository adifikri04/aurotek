<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::post('/api/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout']);
Route::post('/api/logout', [AuthController::class, 'logout']);
Route::get('/api/equipment', [RequestController::class, 'getEquipment']);
Route::post('/api/requests', [RequestController::class, 'storeRequest']);
Route::get('/api/manage-requests', [RequestController::class, 'getRequests']);
Route::match(['put', 'post'], '/api/requests/{id}/status', [RequestController::class, 'updateStatus']);
Route::get('/api/maintenance-history', [RequestController::class, 'getHistory']);

// FR008: Report generation API (Maintenance & Usage separated)
Route::get('/api/generate-monthly-report', [ReportController::class, 'generateMonthlyReport']);
Route::get('/api/report-summary', [ReportController::class, 'getSummary']);
Route::get('/api/generate-usage-report', [ReportController::class, 'generateUsageReport']);
Route::get('/api/usage-report-summary', [ReportController::class, 'getUsageSummary']);

// Inventory CRUD APIs
Route::get('/api/inventory', [EquipmentController::class, 'index']);
Route::post('/api/inventory', [EquipmentController::class, 'store']);
Route::match(['put', 'post'], '/api/inventory/{id}', [EquipmentController::class, 'update']);
Route::delete('/api/inventory/{id}/proofs/{proofId}', [EquipmentController::class, 'destroyProof']);
Route::delete('/api/inventory/{id}', [EquipmentController::class, 'destroy']);
Route::post('/api/inventory/{id}/usage', [EquipmentController::class, 'logUsage']);
Route::get('/api/usage-logs', [EquipmentController::class, 'listUsageLogs']);

// Per-item QR & Batch Program usage tracking
Route::get('/qr/equipment/{token}', [EquipmentController::class, 'showQrUsage']);
Route::get('/api/qr/equipment/{token}', [EquipmentController::class, 'lookupQrToken']);
Route::post('/api/qr/equipment/{token}/usage', [EquipmentController::class, 'logQrUsage']);
Route::post('/api/qr/batch-usage', [EquipmentController::class, 'batchQrUsage']);
Route::get('/equipment-qr-tags', [EquipmentController::class, 'qrTagsSheet']);
Route::get('/qr-scanner', [EquipmentController::class, 'qrScanner']);

// Admin External Inspection APIs
Route::get('/inspections', [InspectionController::class, 'index']);
Route::get('/api/inspections', [InspectionController::class, 'list']);
Route::post('/api/inspections', [InspectionController::class, 'store']);
Route::delete('/api/inspections/{id}', [InspectionController::class, 'destroy']);

// Authenticated proof & certificate serving
Route::get('/uploads/{folder}/{filename}', function (string $folder, string $filename) {
    $allowedFolders = ['maintenance-proofs', 'equipment-proofs', 'inspection-certs'];
    if (! in_array($folder, $allowedFolders, true)) {
        abort(404);
    }

    if (! Auth::check()) {
        abort(403);
    }

    if ($folder === 'inspection-certs' && User::activeRole() !== 'admin') {
        abort(403);
    }

    $path = $folder.'/'.basename($filename);
    if (! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
});

Route::get('/', function () {
    return view('index');
});
Route::get('/index', function () {
    return view('index');
});

Route::get('/admin', [DashboardController::class, 'showAdminDashboard']);
Route::get('/staff', [DashboardController::class, 'showStaffDashboard']);
Route::get('/technician', [DashboardController::class, 'showTechnicianDashboard']);
Route::get('/equipment-inventory', function () {
    if (! Auth::check()) {
        return redirect('/');
    }

    return view('equipment-inventory');
});
Route::get('/equipment-usage', function () {
    return view('equipment-usage');
});
Route::get('/usage-history', function () {
    if (! Auth::check()) {
        return redirect('/');
    }

    return view('usage-history');
});
Route::get('/maintenance-history', function () {
    if (! Auth::check()) {
        return redirect('/');
    }

    return view('maintenance-history');
});
Route::get('/manage-requests', function () {
    if (! Auth::check()) {
        return redirect('/');
    }

    return view('manage-requests');
});
Route::get('/monthly-report', function () {
    if (! User::canExportReports()) {
        return redirect('/');
    }

    return view('monthly-report');
});
Route::get('/notification-center', [NotificationController::class, 'index']);
Route::get('/api/notifications', [NotificationController::class, 'list']);
Route::get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount']);
Route::post('/api/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
Route::post('/api/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
Route::post('/api/notifications/broadcast', [NotificationController::class, 'broadcast']);
Route::get('/submit-request', function () {
    return view('submit-request');
});

Route::get('/user-management', [UserController::class, 'index']);
Route::get('/api/users', [UserController::class, 'getUsers']);
Route::post('/api/users', [UserController::class, 'store']);
Route::delete('/api/users/{id}', [UserController::class, 'destroy']);
