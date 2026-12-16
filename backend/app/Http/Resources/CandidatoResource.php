<?php

namespace App\Http\Resources;

use App\Support\ArchivoPrivado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\UsuarioResource;

class CandidatoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $privado = $request->user('sanctum')?->puedeVerDatosPrivadosDe($this->usuario_id) ?? false;

        return [
            'id' => $this->id,
            'usuario_id' => $this->usuario_id,
            'apellidos' => $this->apellidos,
            'fecha_nacimiento' => $this->when($privado, $this->fecha_nacimiento),
            'descripcion' => $this->descripcion,
            'ubicacion' => $this->ubicacion,
            'url_cv' => $this->when($privado, fn () => ArchivoPrivado::url($this->url_cv)),
            'experiencia' => $this->experiencia,
            'educacion' => $this->educacion,
            'habilidades' => $this->habilidades,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'usuario' => new UsuarioResource($this->whenLoaded('usuario')),
        ];
    }
}
