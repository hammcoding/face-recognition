<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KelasController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\FaceController;
use App\Http\Controllers\Api\AttendanceController;

// 1. Public Routes
Route::post('/login', [AuthController::class, 'login']);

// 2. Protected Routes (Otentikasi Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);

    // Dashboard Data
    Route::get('/dashboard', [AttendanceController::class, 'dashboard']);

    // Teacher Management (Admin Only)
    Route::middleware('role:admin')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index']);
        Route::post('/teachers', [TeacherController::class, 'store']);
        Route::put('/teachers/{id}', [TeacherController::class, 'update']);
        Route::delete('/teachers/{id}', [TeacherController::class, 'destroy']);
    });

    // Class Management (Admin / Guru / Siswa can view, Admin creates)
    Route::get('/classes', [KelasController::class, 'index']);
    Route::post('/classes', [KelasController::class, 'store'])->middleware('role:admin');

    // Student Management (Admin / Guru can view, Admin edits)
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/students', [StudentController::class, 'store'])->middleware('role:admin');
    Route::put('/students/{id}', [StudentController::class, 'update'])->middleware('role:admin');
    Route::delete('/students/{id}', [StudentController::class, 'destroy'])->middleware('role:admin');

    // Face Recognition (Admin Only for register, Auth for recognize)
    Route::post('/face/register', [FaceController::class, 'register'])->middleware('role:admin');
    Route::post('/face/recognize', [FaceController::class, 'recognize']);
    Route::post('/face/liveness', [FaceController::class, 'liveness']);

    // Attendance (Absensi)
    Route::post('/attendance/checkin', [AttendanceController::class, 'checkin']);
    Route::post('/attendance/checkout', [AttendanceController::class, 'checkout']);
    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::get('/attendance/summary', [AttendanceController::class, 'summary']);
    Route::delete('/attendance/{id}', [AttendanceController::class, 'destroy'])->middleware('role:admin');
    Route::get('/reports', [AttendanceController::class, 'reports']);
    Route::post('/attendance/manual', [AttendanceController::class, 'manualVerification'])->middleware('role:admin|guru');
});

