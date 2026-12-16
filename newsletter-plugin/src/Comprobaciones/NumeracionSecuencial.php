<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

/**
 * Las listas y tablas numeradas que otros documentos citan por número no tienen huecos ni repetidos:
 * filas de docs/00, decisiones y pendientes de docs/05, y puntos y preguntas de docs/06.
 */
final class NumeracionSecuencial implements Comprobacion
{
    public function nombre(): string
    {
        return 'numeración sin huecos';
    }

    public function ejecutar(Documentos $docs): Resultado
    {
        $problemas = [];
        $series = (new Indice($docs))->series();
        foreach ($series as $nombre => $numeros) {
            $esperado = $numeros === [] ? [] : range(1, count($numeros));
            if ($numeros === []) {
                $problemas[] = "$nombre: no se encontró ninguna entrada";
            } elseif ($numeros !== $esperado) {
                $problemas[] = "$nombre: la numeración no es 1..N seguida (" . implode(', ', $numeros) . ')';
            }
        }
        return Resultado::segun('numeracion', $problemas);
    }
}
