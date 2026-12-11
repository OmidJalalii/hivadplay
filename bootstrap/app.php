<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
return Application::configure(basePath:dirname(__DIR__))
    ->withRouting(web:__DIR__.'/../routes/web.php',commands:__DIR__.'/../routes/console.php',health:'/up')
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['prefix'=>'api/v1','middleware'=>['web','auth','active']])
    ->withMiddleware(function(Middleware $m):void {
        $m->append(App\Http\Middleware\ProtectWorkspace::class);
        $m->alias(['active'=>App\Http\Middleware\EnsureActive::class,'admin'=>App\Http\Middleware\EnsureAdmin::class]);
        $m->redirectGuestsTo('/#/login');
    })
    ->withExceptions(function(Exceptions $e):void {
        $e->shouldRenderJsonWhen(fn(Request $r, Throwable $t)=>$r->is('api/*')||$r->expectsJson());
    })->create();
