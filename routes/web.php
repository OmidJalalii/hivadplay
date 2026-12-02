<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdSlotManagementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fa');
Route::get('/project-media/{project}/{key}', [SubmissionController::class, 'media'])->name('submissions.media');

Route::prefix('{locale}')->where(['locale' => 'fa|en'])->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/games', [GameController::class, 'index'])->name('games.index');
    Route::get('/games/{game:slug}', [GameController::class, 'show'])->name('games.show');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.store');
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::middleware('role:owner,admin')->group(function () {
            Route::get('/submit-game', [SubmissionController::class, 'create'])->name('submissions.create');
            Route::post('/submit-game', [SubmissionController::class, 'store'])->name('submissions.store');
            Route::get('/submit-game/{project}/{step}', [SubmissionController::class, 'step'])->where('step', '[1-5]')->name('submissions.step');
            Route::post('/submit-game/{project}/{step}', [SubmissionController::class, 'save'])->where('step', '[1-5]')->name('submissions.save');
        });
        Route::get('/project-files/{project}/{key}', [SubmissionController::class, 'download'])->name('submissions.download');
        Route::middleware('role:expert,admin')->prefix('dashboard/project-review')->group(function () {
            Route::get('/', [SubmissionController::class, 'queue'])->name('submissions.queue');
            Route::get('/{project}', [SubmissionController::class, 'review'])->name('submissions.review');
            Route::post('/{project}', [SubmissionController::class, 'decide'])->name('submissions.decide');
        });
        Route::middleware('role:owner,expert,admin')->prefix('dashboard')->name('dashboard.')->group(function () {
            Route::get('/ad-slots', [AdSlotManagementController::class, 'index'])->name('ad-slots.index');
            Route::get('/games/{game}/ad-slots/create', [AdSlotManagementController::class, 'create'])->name('ad-slots.create');
            Route::post('/games/{game}/ad-slots', [AdSlotManagementController::class, 'store'])->name('ad-slots.store');
            Route::get('/ad-slots/{slot}/edit', [AdSlotManagementController::class, 'edit'])->name('ad-slots.edit');
            Route::put('/ad-slots/{slot}', [AdSlotManagementController::class, 'update'])->name('ad-slots.update');
        });
    });

    Route::middleware(['auth', 'role:brand,investor,expert,admin'])->group(function () {
        Route::get('/games/{game:slug}/order/{type}', [InquiryController::class, 'create'])
            ->where(['type' => 'ad|investment_intro|customization|campaign'])->name('inquiries.create');
        Route::post('/games/{game:slug}/order/{type}', [InquiryController::class, 'store'])
            ->where(['type' => 'ad|investment_intro|customization|campaign'])->name('inquiries.store');
    });
});

