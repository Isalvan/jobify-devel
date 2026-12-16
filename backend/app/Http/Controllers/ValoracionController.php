<?php

namespace App\Http\Controllers;

use App\Models\Valoracion;
use App\Http\Requests\StoreValoracionRequest;
use App\Http\Resources\ValoracionResource;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class ValoracionController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/valoraciones",
     *     summary="Listar valoraciones",
     *     tags={"Valoraciones"},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de valoraciones"
     *     )
     * )
     */
    public function index()
    {
        return ValoracionResource::collection(Valoracion::all());
    }

    /**
     * @OA\Post(
     *     path="/api/valoraciones",
     *     summary="Crear valoración",
     *     tags={"Valoraciones"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/StoreValoracionRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Valoración creada"
     *     )
     * )
     */
    public function store(StoreValoracionRequest $request)
    {
        $user = $request->user();
        if (!$user->candidato) {
            abort(403, 'Solo los candidatos pueden realizar valoraciones.');
        }

        if (!$user->candidato->aplicaciones()->where('trabajo_id', $request->trabajo_id)->exists()) {
            abort(403, 'Solo puedes valorar ofertas a las que has aplicado.');
        }

        $valoracion = Valoracion::updateOrCreate(
            [
                'trabajo_id' => $request->trabajo_id,
                'candidato_id' => $user->candidato->id,
            ],
            [
                'puntuacion' => $request->puntuacion,
                'comentario' => $request->comentario,
            ]
        );

        // Notify the company
        try {
            $empresaUsuario = $valoracion->trabajo->empresa->usuario;
            if ($empresaUsuario) {
                $empresaUsuario->notify(new \App\Notifications\NewJobReview($valoracion));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to notify company about review: " . $e->getMessage());
        }

        return new ValoracionResource($valoracion);
    }
    /**
     * @OA\Delete(
     *     path="/api/valoraciones/{valoracion}",
     *     summary="Eliminar valoración",
     *     tags={"Valoraciones"},
     *     @OA\Parameter(
     *         name="valoracion",
     *         in="path",
     *         required=true,
     *         description="ID de la valoración",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Valoración eliminada"
     *     )
     * )
     */
    public function destroy(Valoracion $valoracion)
    {
        $this->authorize('delete', $valoracion);
        $valoracion->delete();
        return response()->noContent();
    }
}
