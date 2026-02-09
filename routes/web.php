<?php

use App\Http\Controllers\AdministrativosController;
use App\Http\Controllers\GestoresController;
use App\Http\Controllers\OperariosController;
use App\Http\Controllers\UsuariosController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'login')->name('login');

Route::get('/login/{rol}', function ($rol) {
    return view('login', compact('rol'));
});

Route::middleware('auth:gestor')->group(function () {

    Route::post('/registrar-usuario',
        [UsuariosController::class, 'registro']
    );

    Route::get('/listadoUsuarios',
        [UsuariosController::class, 'listadoUsuarios']
    );

    Route::put('/gestor/{id}',
        [GestoresController::class, 'update']
    );

    Route::put('/administrativo/{id}',
        [AdministrativosController::class, 'update']
    );

    Route::put('/operario/{id}',
        [OperariosController::class, 'update']
    );
});

