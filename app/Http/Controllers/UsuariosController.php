<?php

namespace App\Http\Controllers;

use App\Models\Administrativo;
use App\Models\Gestor;
use App\Models\Operario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UsuariosController extends Controller
{
    public function login(Request $request, $rol) {
        
        //compruebo que el rol existe, rol lo coge desde la ruta cuando hago /login/{rol} (?)
        //si no se retorna un error 400 de datos invalidos y el servidor no lo puede procesar
        if (!in_array($rol, ['gestor', 'administrativo', 'operario'])) {
            return response()->json(['message' => 'Rol inválido'], 400);
        }

        //validamos credenciales
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        //intentamos el login y si es correcto inciamos una session 
         if (Auth::guard($rol)->attempt($credentials)) {
            $request->session()->regenerate();

           return redirect()->away('http://localhost:5174');
        }

          return back()->withErrors([
        'email' => 'Credenciales no válidas'
    ]);
    }

    public function logout (Request $request){

        //cierra sesion de cualquier guard activo 
        Auth::logout();
        //invalidamos la sesion y regeneramos el token 
        //Cookie de sesion -> quién eres
        $request->session()->invalidate();
        //cuando el formulario de login se carga, laravel general un tokenn CSRF y lo envía a una cookie (XSRF-TOKEN)
        //cuando hago el regenerate se cambia para la siguiente petición
        //cookie de token -> desde donde vienes 
        $request->session()->regenerateToken();
        return response()->json(['message' => 'Sesión cerrada']);

    }

    //funcion para verificar desde react con axios, osea que le dices qué usuario se ha logeado
    public function getUser(Request $request)
    {
        // React preguntará aquí nada más cargar para saber quién es
        foreach (['gestor', 'administrativo', 'operario'] as $guard) {
            if (Auth::guard($guard)->check()) {
                return response()->json([
                    'authenticated' => true,
                    'user' => Auth::guard($guard)->user(),
                    'role' => $guard
                ]);
            }
        }

        return response()->json(['authenticated' => false], 401);
    }


    public function listadoUsuarios(Request $request)
    {
        // Usuarios por rol
        $gestores = Gestor::all();
        foreach ($gestores as $g) {
            $g->rol = 'gestor';
        }

        $administrativos = Administrativo::all();
        foreach ($administrativos as $a) {
            $a->rol = 'administrativo';
        }

        $operarios = Operario::all();
        foreach ($operarios as $o) {
            $o->rol = 'operario';
        }

        // Si no se pide detalle
        if (!$request->filled('id')) {

            return view('listadoUsuarios', [
                'gestores' => $gestores,
                'administrativos' => $administrativos,
                'operarios' => $operarios,
                'usuarioSeleccionado' => null,
                'rol' => null
            ]);
        }

        // Si se pide detalle
        $rol = $request->rol;

        if ($rol == 'gestor') {
            $usuarioSeleccionado = Gestor::findOrFail($request->id);
        }
        elseif ($rol == 'administrativo') {
            $usuarioSeleccionado = Administrativo::findOrFail($request->id);
        }
        elseif ($rol == 'operario') {
            $usuarioSeleccionado = Operario::findOrFail($request->id);
        }

        return view('listadoUsuarios', [
            'gestores' => $gestores,
            'administrativos' => $administrativos,
            'operarios' => $operarios,
            'usuarioSeleccionado' => $usuarioSeleccionado,
            'rol' => $rol
        ]);
    }


    public function registro(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'apellidos' => 'required|string|max:255',
        'email' => 'required|email',
        'password' => 'required|min:6',
        'rol' => 'required|in:gestor,administrativo,operario',
        'observaciones' => 'nullable|string',
        'telefono' => 'nullable|string',
        'imagen' => 'nullable'
    ]);

    $data = [
        'name' => $request->name,
        'apellidos' => $request->apellidos,
        'email' => $request->email,
        'telefono' => $request->telefono,
        'observaciones' => $request->observaciones,
        'password' => Hash::make($request->password),
        'imagen' => $request->imagen
    ];

    switch ($request->rol) {

        case 'gestor':
            Gestor::create($data);
            return redirect()->route('listadoUsuarios')
                ->with('success', 'Gestor creado correctamente');

        case 'administrativo':
            Administrativo::create($data);
            return redirect()->route('listadoUsuarios')
                ->with('success', 'Administrativo creado correctamente');

        case 'operario':
            Operario::create($data);
            return redirect()->route('listadoUsuarios')
                ->with('success', 'Operario creado correctamente');
    }
}

}
