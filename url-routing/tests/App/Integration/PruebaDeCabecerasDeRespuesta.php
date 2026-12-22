<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeCabeceras;

/** Lo común de las pruebas de lo que responde el sitio: la huella de una respuesta, para compararla con la de una página que no existe. */
abstract class PruebaDeCabecerasDeRespuesta extends PruebaDeCabeceras
{
    /**
     * Everything about a response that one request may share with another: status,
     * body and headers, without the ones that change on every request.
     *
     * @param array{status: int, headers: array<string, list<string>>, body: string} $r
     * @return array{int, string, array<string, list<string>>}
     */
    protected static function huella(array $r): array
    {
        $cabeceras = array_diff_key($r['headers'], array_flip(self::VARIABLES));
        ksort($cabeceras);

        return [$r['status'], $r['body'], $cabeceras];
    }
}
