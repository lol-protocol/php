<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

/**
 * La nota «Quedan abiertas: la N, …» de docs/00 coincide con las filas cuyo estado sigue abierto
 * (propuesta, pendiente, diferido, ampliada, revisada o con «falta»). Una fila «Reemplazada» no cuenta.
 */
final class AbiertasCoherentes implements Comprobacion
{
    public function nombre(): string
    {
        return 'filas abiertas de docs/00';
    }

    public function ejecutar(Documentos $docs): Resultado
    {
        $texto = $docs->texto(Indice::D00);
        if (!preg_match('/^- Quedan abiertas: (.+)$/m', $texto, $nota)) {
            return Resultado::error('sin_nota', ['docs/00: no hay una nota «Quedan abiertas: …»']);
        }
        preg_match_all('/\bla (\d+)\b/', $nota[1], $citadas);
        $citadas = array_map('intval', $citadas[1]);

        $abiertas = [];
        foreach (Markdown::filasNumeradas($texto) as $numero => $fila) {
            $celdas = Markdown::celdas($fila);
            $estado = end($celdas);
            if (str_starts_with($estado, 'Reemplazada')) {
                continue;
            }
            if (preg_match('/Propuesta|Pendiente|Diferido|Ampliada|Revisada|falta/iu', $estado) === 1) {
                $abiertas[] = $numero;
            }
        }

        $problemas = [];
        foreach (array_diff($abiertas, $citadas) as $n) {
            $problemas[] = "la fila $n de docs/00 sigue abierta pero la nota «Quedan abiertas» no la cita";
        }
        foreach (array_diff($citadas, $abiertas) as $n) {
            $problemas[] = "la nota «Quedan abiertas» cita la fila $n, que ya no está abierta";
        }
        return Resultado::segun('abiertas', $problemas);
    }
}
