<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Services\OtpSender;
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
        Route::middleware('admin')->prefix('admin')->group(function(){
            Route::get('/dashboard',[DashboardController::class,'admin']);
            Route::get('/users',[AdminUserController::class,'index']);
            Route::post('/users',[AdminUserController::class,'store']);
            Route::put('/users/{user}',[AdminUserController::class,'update']);
        });
    });
});
