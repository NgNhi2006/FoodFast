<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\ValidateAccountSession::class, \App\Http\Middleware\ProtectAdminPaths::class]);
        $middleware->appendToPriorityList(\Illuminate\Session\Middleware\StartSession::class, \App\Http\Middleware\ValidateAccountSession::class);
        $middleware->appendToPriorityList(\App\Http\Middleware\ValidateAccountSession::class, \App\Http\Middleware\ProtectAdminPaths::class);
        // Existing content, including trailing whitespace, survives an unchanged edit.
        $middleware->trimStrings(except: [
            'tendangnhap', 'matkhau', 'matkhau_confirmation', 'current_password', 'hoten', 'tensp', 'mota', 'ghichu',
            'diemnoibat', 'dieukienchamsoc', 'cachchamsoc', 'xuatxu',
            'ngaydang', 'kichthuoc', 'nguoidang', 'giongloai', 'tennhom',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['matkhau','matkhau_confirmation','password','password_confirmation','current_password','code','recovery_code','token']);
    })->create();
