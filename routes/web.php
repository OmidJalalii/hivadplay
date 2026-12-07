<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Services\OtpSender;
use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AdminAcademyController;
use Illuminate\Support\Facades\Route;
Route::view('/','app');Route::view('/login','app');
Route::prefix('api/v1')->group(function(){
    Route::get('/config',fn(OtpSender $s)=>response()->json(['demo'=>$s->demo(),'csrf_token'=>csrf_token()]));
    Route::post('/auth/request',[AuthController::class,'requestCode'])->block(10,10);
    Route::post('/auth/verify',[AuthController::class,'verify'])->block(10,10);
    Route::middleware(['auth','active'])->group(function(){
        Route::get('/me',[AuthController::class,'me']);
        Route::post('/auth/logout',[AuthController::class,'logout']);
        Route::get('/dashboard',[DashboardController::class,'member']);
        Route::get('/academy',[AcademyController::class,'show']);
        Route::post('/academy/purchase',[AcademyController::class,'purchase']);
        Route::post('/academy/lessons/{lesson}/complete',[AcademyController::class,'complete']);
        Route::post('/academy/exam/start',[AcademyController::class,'start']);
        Route::post('/academy/exam/{attempt}/submit',[AcademyController::class,'submit']);
        Route::get('/wallet',[AcademyController::class,'wallet']);
        Route::middleware('admin')->prefix('admin')->group(function(){
            Route::get('/dashboard',[DashboardController::class,'admin']);
            Route::get('/academy',[AdminAcademyController::class,'show']);
            Route::post('/academy/packages',[AdminAcademyController::class,'package']);
            Route::put('/academy/packages/{id}',[AdminAcademyController::class,'package'])->whereNumber('id');
            Route::post('/academy/lessons',[AdminAcademyController::class,'lesson']);
            Route::put('/academy/lessons/{id}',[AdminAcademyController::class,'lesson'])->whereNumber('id');
            Route::post('/academy/questions',[AdminAcademyController::class,'question']);
            Route::put('/academy/questions/{id}',[AdminAcademyController::class,'question'])->whereNumber('id');
            Route::post('/academy/reviews/{attempt}',[AdminAcademyController::class,'review'])->whereNumber('attempt');
            Route::get('/users',[AdminUserController::class,'index']);
            Route::post('/users',[AdminUserController::class,'store']);
            Route::put('/users/{user}',[AdminUserController::class,'update']);
        });
    });
});

