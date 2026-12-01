<?php

use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableEntryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EntryApprovalController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\MaterialController;


Route::get('/', function () {
    return view('welcome');
});

Route::get('/timetable', [TimetableController::class, 'index']);

Route::middleware('auth')->group(function () {
    Route::get('/entries', [TimetableEntryController::class, 'index']);
    Route::get('/entries/create', [TimetableEntryController::class, 'create']);
    Route::post('/entries', [TimetableEntryController::class, 'store']);
    Route::delete('/entries/{id}', [TimetableEntryController::class, 'destroy']);
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::post('/courses/{course}/reviews', [CourseController::class, 'storeReview']);
    Route::delete('/reviews/{review}', [CourseController::class, 'destroyReview']);
    Route::post('/courses/{course}/favorite', [CourseController::class, 'favorite']);
    Route::delete('/courses/{course}/favorite', [CourseController::class, 'unfavorite']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/credits', [CreditController::class, 'index']);
    // だれがダウンロードできるかは MaterialPolicy で決める（教務課と承認済みの学生）
    Route::get('/materials/{material}/download', [MaterialController::class, 'download']);
    Route::middleware('can:decide-enrollments')->group(function () {
        Route::get('/admin/entries', [EntryApprovalController::class, 'index']);
        Route::post('/admin/entries/{entry}/approve', [EntryApprovalController::class, 'approve']);
        Route::post('/admin/entries/{entry}/reject', [EntryApprovalController::class, 'reject']);
        Route::post('/courses/{course}/announcements', [AnnouncementController::class, 'store']);
        Route::post('/courses/{course}/materials', [MaterialController::class, 'store']);
        Route::post('/materials/{material}/replace', [MaterialController::class, 'replace']);
    });
});
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);