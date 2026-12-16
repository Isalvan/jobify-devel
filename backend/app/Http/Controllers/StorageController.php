<?php

namespace App\Http\Controllers;

use App\Support\ArchivoPrivado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StorageController extends Controller
{
    public function download(Request $request, string $path)
    {
        $privado = ArchivoPrivado::es($path);

        if ($privado && !$request->hasValidRelativeSignature()) {
            abort(403, 'El enlace no es válido o ha caducado.');
        }

        $disco = $privado ? ArchivoPrivado::disco($path) : Storage::disk('public');

        if (!$disco->exists($path)) {
            abort(404, 'File not found');
        }

        return $disco->response($path);
    }
}
