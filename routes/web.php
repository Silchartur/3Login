<?php

use App\Http\Controllers\AdministrativosController;
use App\Http\Controllers\GestoresController;
use App\Http\Controllers\OperariosController;
use App\Http\Controllers\UsuariosController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


//LOGIN

//se encarha de redirigir si no se ha hecho el login bien (?)
Route::view('/login', 'login')->name('login');

Route::get('/login/{rol}', function ($rol) {
    return view('login', compact('rol'));
});


// procesar login
Route::post('/login/{rol}', [UsuariosController::class, 'login']);



// RUTAS GESTOR 
Route::middleware('auth:gestor')->group(function () {

    //CREAR USUARIOS
    Route::view('/registrar', 'registrar')
        ->name('registrarinicio');

    Route::post('/registrar-usuario',
        [UsuariosController::class, 'registro'])
        ->name('registrar');

    //Listado usuarios 
    Route::get('/listadoUsuarios',
        [UsuariosController::class, 'listadoUsuarios'])
        ->name('listadoUsuarios');

    //updates
    Route::put('/gestor/{id}',
        [GestoresController::class, 'update'])
        ->name('gestor_update');

    Route::put('/administrativo/{id}',
        [AdministrativosController::class, 'update'])
        ->name('administrativo_update');

    Route::put('/operario/{id}',
        [OperariosController::class, 'update'])
        ->name('operario_update');
});



//RUTAS PARA USUARIOS LOGUEADOS 
Route::middleware(['auth:gestor,administrativo,operario'])->group(function () {

    /* saber usuario actual */
    Route::get('/usuario',
        [UsuariosController::class, 'getUser']);

    /* logout */
    Route::post('/logout',
        [UsuariosController::class, 'logout']);
});
