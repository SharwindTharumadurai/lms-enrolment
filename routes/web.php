<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrolmentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::post('/courses/{course}/enrol', [EnrolmentController::class, 'store'])->name('enrolments.store');
    Route::get('/enrolments', [EnrolmentController::class, 'index'])->name('enrolments.index');
    Route::delete('/enrolments/{enrolment}', [EnrolmentController::class, 'destroy'])->name('enrolments.destroy');
});

require __DIR__.'/auth.php';