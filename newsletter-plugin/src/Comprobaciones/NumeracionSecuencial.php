<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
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
        $d5 = $docs->texto('docs/05-riesgos-y-pendientes.md');
        $d6 = $docs->texto('docs/06-ley-21719.md');
        $series = [
            'docs/00, filas' => array_keys(Markdown::filasNumeradas($docs->texto('docs/00-inconsistencias.md'))),
            'docs/05, decisiones tomadas' => Markdown::itemsNumerados(Markdown::seccion($d5, 'Decisiones tomadas')),
            'docs/05, decisiones pendientes' => Markdown::itemsNumerados(Markdown::seccion($d5, 'Decisiones pendientes')),
            'docs/06, §3 lo que decide el equipo' => Markdown::itemsNumerados(Markdown::seccion($d6, '3.')),
            'docs/06, §4 preguntas' => Markdown::itemsNumerados(Markdown::seccion($d6, '4.')),
        ];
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
