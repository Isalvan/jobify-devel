<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;
use App\Models\Candidato;
use App\Models\Empresa;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/login",
     *     summary="Iniciar sesión",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/LoginRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login exitoso"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Credenciales inválidas"
     *     )
     * )
     */
    public function authenticate(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        /** @var \App\Models\Usuario $user */
        $user = Auth::user();

        if ($user->estado !== 'ACTIVO') {
            throw ValidationException::withMessages([
                'email' => 'Esta cuenta está desactivada.',
            ]);
        }

        $user->load(['candidato', 'empresa', 'empleado']);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login exitoso',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/logout",
     *     summary="Cerrar sesión",
     *     tags={"Auth"},
     *     @OA\Response(
     *         response=200,
     *         description="Logout exitoso"
     *     )
     * )
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout exitoso'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/register",
     *     summary="Registrar nuevo usuario",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/RegisterRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Usuario registrado exitosamente"
     *     )
     * )
     */
    public function store(RegisterRequest $request)
    {
        return DB::transaction(function () use ($request) {
            $esEmpresa = $request->tipo === 'EMPRESA';

            // 1. Crear Usuario
            $user = Usuario::create([
                'nombre' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'telefono' => $request->telefono,
                'rol' => $esEmpresa ? 'EMPRESA' : 'CANDIDATO',
                'estado' => 'ACTIVO',
            ]);

            // 2. Crear el perfil asociado
            if ($esEmpresa) {
                Empresa::create([
                    'usuario_id' => $user->id,
                    'descripcion' => $request->descripcion,
                    'sector' => $request->sector,
                    'tamano_empresa' => $request->tamano_empresa,
                    'ubicacion' => $request->ubicacion,
                    'web' => $request->web,
                ]);
            } else {
                Candidato::create([
                    'usuario_id' => $user->id,
                    'apellidos' => $request->apellidos,
                    'fecha_nacimiento' => $request->fecha_nacimiento,
                    'descripcion' => $request->descripcion,
                    'ubicacion' => $request->ubicacion,
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;
            $user->load(['candidato', 'empresa']);

            return response()->json([
                'message' => 'Usuario registrado exitosamente',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user
            ], 201);
        });
    }
}
