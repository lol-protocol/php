<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Resultado;
use LolProtocol\NewsletterPlugin\Docs\Rutas;

/**
 * Las listas y tablas numeradas que otros documentos citan por número no tienen huecos ni repetidos:
 * filas de docs/00, decisiones y pendientes de docs/05, y puntos y preguntas de docs/06.
 * La tabla de docs/06 sí se salta números a propósito: ahí solo se mira que no se repitan ni se desordenen.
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
        $indice = new Indice($docs);
        foreach ($indice->series() as $nombre => $numeros) {
            $esperado = $numeros === [] ? [] : range(1, count($numeros));
            if ($numeros === []) {
                $problemas[] = "$nombre: no se encontró ninguna entrada";
            } elseif ($numeros !== $esperado) {
                $problemas[] = "$nombre: la numeración no es 1..N seguida (" . implode(', ', $numeros) . ')';
            }
        }
        $filas06 = $indice->filasDe(Rutas::D06);
        $enOrden = array_values(array_unique($filas06));
        sort($enOrden);
        if ($filas06 !== $enOrden) {
            $problemas[] = 'docs/06, filas: hay números repetidos o desordenados (' . implode(', ', $filas06) . ')';
        }
        return Resultado::segun('numeracion', $problemas);
    }
}
