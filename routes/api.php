<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\GestoresController;
use App\Http\Controllers\AdministrativosController;
use App\Http\Controllers\OperariosController;

Route::post('/login/{rol}', [UsuariosController::class, 'login']);

Route::middleware('auth:gestor,administrativo,operario')->group(function () {
    Route::post('/logout', [UsuariosController::class, 'logout']);
});

