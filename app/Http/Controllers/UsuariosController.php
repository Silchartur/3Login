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
    /* public function login(Request $request, $rol) {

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
    }*/

    public $successStatus = 200;

    public function login(Request $request, $rol)
    {
        if (!in_array($rol, ['gestor', 'administrativo', 'operario'])) {
            return response()->json(['message' => 'Rol inválido'], 400);
        }

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Elegimos modelo según rol
        switch ($rol) {
            case 'gestor':
                $model = Gestor::class;
                break;

            case 'administrativo':
                $model = Administrativo::class;
                break;

            case 'operario':
                $model = Operario::class;
                break;
        }

        $user = $model::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales incorrectas'
            ], 401);
        }

        // Crear token Passport
        $token = $user->createToken('TokenUsuario')->accessToken;

        return response()->json([
            'success' => [
                'token' => $token,
                'name' => $user->name,
                'id' => $user->id,
                'rol' => $rol,
            ]
        ]);
    }


    /*public function logout(Request $request)
    {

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
    }*/

    public function logout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'error' => 'No autorizado'
            ], 401);
        }

        $user->token()->revoke();

        return response()->json([
            'success' => [
                'message' => 'Has salido correctamente'
            ]
        ]);
    }


    //funcion para verificar desde react con axios, osea que le dices qué usuario se ha logeado
    /*public function getUser(Request $request)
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
    }*/


    public function listadoUsuarios(Request $request)
    {
        $gestores = Gestor::all()->each(function ($g) {
            $g->rol = 'gestor';
        });

        $administrativos = Administrativo::all()->each(function ($a) {
            $a->rol = 'administrativo';
        });

        $operarios = Operario::all()->each(function ($o) {
            $o->rol = 'operario';
        });

        $usuarioSeleccionado = null;
        $rol = $request->rol;

        if ($request->id && $rol) {

            $models = [
                'gestor' => Gestor::class,
                'administrativo' => Administrativo::class,
                'operario' => Operario::class,
            ];

            if (isset($models[$rol])) {
                $usuarioSeleccionado = $models[$rol]::findOrFail($request->id);
            }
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

        try {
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
                    $gestor = Gestor::create($data);
                    $token =  $gestor->createToken('TokenUsuario')->accessToken;
                    return response()->json([
                        'success' => [
                            'token' => $token,
                            'name' => $gestor->name,
                        ]
                    ], 201);

                case 'administrativo':
                    $administrativo = Administrativo::create($data);
                    $token = $administrativo->createToken('TokenUsuario')->accessToken;
                    return response()->json([
                        'success' => [
                            'token' => $token,
                            'name' => $administrativo->name,
                        ]
                    ], 201);

                case 'operario':
                    $operario = Operario::create($data);
                    $token = $operario->createToken('TokenUsuario')->accessToken;
                    return response()->json([
                        'success' => [
                            'token' => $token,
                            'name' => $operario->name,
                        ]
                    ], 201);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'No se pudo registrar el usuario.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }
}
