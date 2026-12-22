<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Abiertas;
use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

/**
 * La nota «Quedan abiertas: la N, …» de docs/00 coincide con las filas cuyo estado sigue abierto
 * (ver `Abiertas::filas()`).
 */
final class AbiertasCoherentes implements Comprobacion
{
    public function nombre(): string
    {
        return 'filas abiertas de docs/00';
    }

    public function ejecutar(Documentos $docs): Resultado
    {
        $abiertas = new Abiertas($docs);
        $citadas = $abiertas->citadas();
        if ($citadas === null) {
            return Resultado::error('sin_nota', ['docs/00: no hay una nota «Quedan abiertas: …»']);
        }

        return Resultado::segun('abiertas', Diferencias::entre(
            $abiertas->filas(),
            $citadas,
            'la fila %s de docs/00 sigue abierta pero la nota «Quedan abiertas» no la cita',
            'la nota «Quedan abiertas» cita la fila %s, que ya no está abierta',
        ));
    }
}
