<?php

namespace App\Http\Controllers;

use App\Models\Aplicacion;
use App\Models\Candidato;
use App\Models\Trabajo;
use App\Models\Empresa;
use App\Http\Requests\StoreAplicacionRequest;
use App\Http\Requests\UpdateAplicacionRequest;
use App\Http\Resources\AplicacionResource;
use Illuminate\Http\Request;
use App\Support\ArchivoPrivado;
use App\Support\QueryHelper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenApi\Annotations as OA;

class AplicacionController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/aplicaciones",
     *     summary="Listar aplicaciones",
     *     tags={"Aplicaciones"},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de aplicaciones"
     *     )
     * )
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Aplicacion::class);

        $user = $request->user();

        if ($user->esAdministrador()) {
            $query = Aplicacion::with(['candidato.usuario', 'trabajo.empresa.usuario', 'documentos']);

            if ($request->has('search')) {
                $search = QueryHelper::escapeLike($request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->whereHas('candidato.usuario', function ($sq) use ($search) {
                        $sq->where('nombre', 'like', "%{$search}%");
                    })->orWhereHas('trabajo', function ($sq) use ($search) {
                        $sq->where('titulo', 'like', "%{$search}%");
                    });
                });
            }

            return AplicacionResource::collection(
                $query->paginate($request->input('per_page', 20))
            );
        }

        if ($user->candidato) {
            return AplicacionResource::collection(
                Aplicacion::porCandidato($user->candidato->id)
                    ->with('trabajo.empresa.usuario')
                    ->latest()
                    ->get()
            );
        }

        if ($empresa = $user->empresaGestionada()) {
            $query = Aplicacion::porEmpresa($empresa->id)
                ->with(['candidato.usuario', 'trabajo', 'documentos']);

            if ($request->has('trabajo_id')) {
                $query->where('trabajo_id', $request->input('trabajo_id'));
            }

            return AplicacionResource::collection($query->get());
        }

        return response()->json([], 200);
    }

    public function show(Aplicacion $aplicacion)
    {
        $this->authorize('view', $aplicacion);

        return new AplicacionResource($aplicacion->load(['candidato.usuario', 'trabajo.empresa.usuario', 'documentos']));
    }

    /**
     * @OA\Post(
     *     path="/api/aplicaciones",
     *     summary="Aplicar a una oferta",
     *     tags={"Aplicaciones"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/StoreAplicacionRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Aplicación creada"
     *     )
     * )
     */
    public function store(StoreAplicacionRequest $request)
    {
        $this->authorize('create', Aplicacion::class);

        $user = $request->user();
        $candidato = $user->candidato;

        $validated = $request->validated();

        if (Trabajo::findOrFail($validated['trabajo_id'])->estado !== 'publicado') {
            return response()->json(['message' => 'Esta oferta no admite candidaturas.'], 422);
        }

        $exists = Aplicacion::where('trabajo_id', $validated['trabajo_id'])
            ->where('candidato_id', $candidato->id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Ya has aplicado a esta oferta.'], 409);
        }

        $aplicacion = Aplicacion::create([
            'trabajo_id' => $validated['trabajo_id'],
            'candidato_id' => $candidato->id,
            'mensaje' => $validated['mensaje'] ?? null,
            'estado' => 'PENDIENTE',
        ]);

        $path = null;
        if ($request->hasFile('cv_file')) {
            $path = $request->file('cv_file')->store('cvs', 'local');
        } elseif ($request->boolean('use_profile_cv') && $candidato->url_cv) {
            $disco = ArchivoPrivado::disco($candidato->url_cv);
            if ($disco->exists($candidato->url_cv)) {
                $path = 'cvs/' . Str::random(40) . '.' . pathinfo($candidato->url_cv, PATHINFO_EXTENSION);
                Storage::disk('local')->put($path, $disco->get($candidato->url_cv));
            }
        }

        if ($path) {
            \App\Models\DocumentoArchivo::create([
                'aplicacion_id' => $aplicacion->id,
                'tipo' => 'cv',
                'ruta_archivo' => $path,
            ]);
        }

        // Notify the company
        try {
            $empresaUsuario = $aplicacion->trabajo->empresa->usuario;
            if ($empresaUsuario) {
                $empresaUsuario->notify(new \App\Notifications\JobApplied($aplicacion));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to notify company: " . $e->getMessage());
        }

        return new AplicacionResource($aplicacion);
    }

    /**
     * @OA\Put(
     *     path="/api/aplicaciones/{aplicacion}",
     *     summary="Actualizar estado de aplicación",
     *     tags={"Aplicaciones"},
     *     @OA\Parameter(
     *         name="aplicacion",
     *         in="path",
     *         required=true,
     *         description="ID de la aplicación",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/UpdateAplicacionRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Aplicación actualizada"
     *     )
     * )
     */
    public function update(UpdateAplicacionRequest $request, Aplicacion $aplicacion)
    {
        $this->authorize('update', $aplicacion);

        $oldStatus = $aplicacion->estado;
        $aplicacion->update($request->validated());

        if ($oldStatus !== $aplicacion->estado) {
            // Notify the candidate
            try {
                $candidatoUsuario = $aplicacion->candidato->usuario;
                if ($candidatoUsuario) {
                    $candidatoUsuario->notify(new \App\Notifications\ApplicationStatusChanged($aplicacion));
                }
            } catch (\Exception $e) {
                \Log::error("Failed to notify candidate: " . $e->getMessage());
            }
        }

        return new AplicacionResource($aplicacion);
    }
    /**
     * @OA\Delete(
     *     path="/api/aplicaciones/{aplicacion}",
     *     summary="Eliminar una aplicación",
     *     tags={"Aplicaciones"},
     *     @OA\Parameter(
     *         name="aplicacion",
     *         in="path",
     *         required=true,
     *         description="ID de la aplicación",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Aplicación eliminada"
     *     )
     * )
     */
    public function destroy(Aplicacion $aplicacion)
    {
        $this->authorize('delete', $aplicacion);

        $aplicacion->delete();

        return response()->json(null, 204);
    }
}
