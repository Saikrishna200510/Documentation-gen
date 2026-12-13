<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

// Public Endpoints
Route::get('/health', fn () => response()->json(['status' => 'ok', 'service' => 'SL IT Solutions API']));
Route::get('/public/settings', [PublicController::class, 'settings']);
Route::post('/public/contact', [PublicController::class, 'contact'])->middleware('throttle:15,1');

// Authentication Endpoints
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:15,1');

// Publicly readable uploaded figure images (unguessable random filenames)
Route::get('/documents/images/{filename}', [DocumentController::class, 'serveImage']);

// Authenticated Routes (Neon Auth / JWT Verified)
Route::middleware(['neon.auth', 'throttle:120,1'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/sync-profile', [AuthController::class, 'syncProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Role Dashboards
    Route::get('/dashboard/admin', [DashboardController::class, 'adminSummary'])->middleware('role:super_admin');
    Route::get('/dashboard/staff', [DashboardController::class, 'staffSummary'])->middleware('role:super_admin,staff');
    Route::get('/dashboard/student', [DashboardController::class, 'studentSummary'])->middleware('role:super_admin,staff,student');

    // Projects CRUD & Review Workflow
    Route::get('/projects/metadata', [ProjectController::class, 'metadata']);
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
    Route::put('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    Route::post('/projects/{project}/submit', [ProjectController::class, 'submit']);
    Route::post('/projects/{project}/review', [ProjectController::class, 'review'])->middleware('role:super_admin,staff');

    // Documentation Generation, Chapter Editing, Image Upload & DOCX/PDF Export
    Route::post('/projects/{project}/generate-document', [DocumentController::class, 'generate']);
    Route::get('/documents/{document}', [DocumentController::class, 'show']);
    Route::put('/documents/{document}', [DocumentController::class, 'update']);
    Route::put('/documents/{document}/chapters/{chapter}', [DocumentController::class, 'updateChapter']);
    Route::get('/documents/{document}/versions', [DocumentController::class, 'versions']);
    Route::post('/documents/{document}/upload-image', [DocumentController::class, 'uploadImage']);
    Route::post('/documents/{document}/export', [DocumentController::class, 'export']);

    // Download History & Secure File Streaming
    Route::get('/generated-files', [DocumentController::class, 'downloadsIndex']);
    Route::get('/generated-files/{file}/download', [DocumentController::class, 'downloadFile']);

    // Templates & Chapters Management (Admin & Staff)
    Route::middleware('role:super_admin,staff')->group(function () {
        Route::get('/admin/templates', [AdminController::class, 'templates']);
        Route::post('/admin/templates', [AdminController::class, 'storeTemplate']);
        Route::post('/admin/templates/{template}/chapters', [AdminController::class, 'addChapter']);
        Route::put('/admin/chapters/{chapter}', [AdminController::class, 'updateChapter']);
        Route::delete('/admin/chapters/{chapter}', [AdminController::class, 'deleteChapter']);
        Route::post('/admin/templates/{template}/reorder-chapters', [AdminController::class, 'reorderChapters']);
    });

    // Super Admin Only Modules
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/admin/users', [AdminController::class, 'users']);
        Route::post('/admin/users', [AdminController::class, 'storeUser']);
        Route::patch('/admin/users/{user}/toggle-active', [AdminController::class, 'toggleUserActive']);

        Route::get('/admin/categories', [AdminController::class, 'categories']);
        Route::post('/admin/categories', [AdminController::class, 'storeCategory']);
        Route::delete('/admin/categories/{category}', [AdminController::class, 'deleteCategory']);

        Route::get('/admin/colleges', [AdminController::class, 'colleges']);
        Route::post('/admin/colleges', [AdminController::class, 'storeCollege']);
        Route::post('/admin/departments', [AdminController::class, 'storeDepartment']);

        Route::get('/admin/activity-logs', [AdminController::class, 'activityLogs']);
        Route::get('/admin/settings', [AdminController::class, 'settings']);
        Route::put('/admin/settings', [AdminController::class, 'updateSettings']);
    });
});
