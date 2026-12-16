<?php

use App\Http\Controllers\Assessor\ApplicationController as AssessorApplicationController;
use App\Http\Controllers\Assessor\ReportController as AssessorReportController;
use App\Http\Controllers\Auth\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Operator\ApplicationController as OperatorApplicationController;
use App\Http\Controllers\Operator\CriterionController;
use App\Http\Controllers\Operator\ReportController as OperatorReportController;
use App\Http\Controllers\Student\ApplicationController as StudentApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::get('/documents/{document}', [DocumentController::class, 'show'])
    ->middleware('auth')
    ->name('documents.show');

Route::middleware(['auth', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'student'])->name('dashboard');
        Route::get('/application', [StudentApplicationController::class, 'show'])->name('application.show');
        Route::post('/application', [StudentApplicationController::class, 'store'])->name('application.store');
        Route::put('/application', [StudentApplicationController::class, 'update'])->name('application.update');
        Route::post('/application/submit', [StudentApplicationController::class, 'submitRevision'])->name('application.submit');
    });

Route::middleware(['auth', 'role:operator'])
    ->prefix('operator')
    ->name('operator.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'operator'])->name('dashboard');
        Route::get('/applications', [OperatorApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [OperatorApplicationController::class, 'show'])->name('applications.show');
        Route::patch('/applications/{application}', [OperatorApplicationController::class, 'update'])->name('applications.update');
        Route::patch('/applications/{application}/verify', [OperatorApplicationController::class, 'verify'])->name('applications.verify');
        Route::patch('/applications/{application}/revision', [OperatorApplicationController::class, 'requestRevision'])->name('applications.revision');
        Route::patch('/documents/{document}', [OperatorApplicationController::class, 'validateDocument'])->name('documents.validate');
        Route::get('/criteria', [CriterionController::class, 'edit'])->name('criteria.edit');
        Route::patch('/criteria', [CriterionController::class, 'update'])->name('criteria.update');
        Route::get('/reports/export', [OperatorReportController::class, 'export'])->name('reports.export');
    });

Route::middleware(['auth', 'role:assessor'])
    ->prefix('assessor')
    ->name('assessor.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'assessor'])->name('dashboard');
        Route::get('/applications', [AssessorApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [AssessorApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/decision', [AssessorApplicationController::class, 'decide'])->name('applications.decide');
        Route::get('/reports/export', [AssessorReportController::class, 'export'])->name('reports.export');
    });
