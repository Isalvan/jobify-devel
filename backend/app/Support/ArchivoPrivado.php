<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * CV y documentos de candidaturas: se guardan en el disco privado y solo se
 * descargan con una URL firmada que caduca.
 */
class ArchivoPrivado
{
    public static function es(string $ruta): bool
    {
        return str_starts_with($ruta, 'cvs/')
            || str_starts_with($ruta, 'cvs_perfil/')
            || str_starts_with($ruta, 'documentos/');
    }

    /** Los archivos subidos antes de este cambio siguen en el disco público. */
    public static function disco(string $ruta)
    {
        return Storage::disk(Storage::disk('local')->exists($ruta) ? 'local' : 'public');
    }

    public static function url(?string $ruta): ?string
    {
        if (!$ruta) {
            return null;
        }

        $url = URL::temporarySignedRoute('storage.file', now()->addHour(), ['path' => $ruta], false);

        return substr($url, strlen('/api/'));
    }
}
