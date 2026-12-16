<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

/**
 * Lo que un documento cita de otro existe: «decisión N» y «pendiente N» de docs/05, «punto N» y
 * «pregunta N» de docs/06, «docs/00-inconsistencias.md, fila N» y las rutas `docs/….md`.
 * Las citas a `CUMPLIMIENTO-LEY-21719.md` son de otro documento y no se comprueban.
 */
final class ReferenciasCruzadas implements Comprobacion
{
    public function nombre(): string
    {
        return 'referencias cruzadas';
    }

    public function ejecutar(Documentos $docs): Resultado
    {
        $d5 = $docs->texto('docs/05-riesgos-y-pendientes.md');
        $d6 = $docs->texto('docs/06-ley-21719.md');
        $existen = [
            'decisión' => Markdown::itemsNumerados(Markdown::seccion($d5, 'Decisiones tomadas')),
            'pendiente' => Markdown::itemsNumerados(Markdown::seccion($d5, 'Decisiones pendientes')),
            'punto' => Markdown::itemsNumerados(Markdown::seccion($d6, '3.')),
            'pregunta' => Markdown::itemsNumerados(Markdown::seccion($d6, '4.')),
        ];
        $filas00 = array_keys(Markdown::filasNumeradas($docs->texto('docs/00-inconsistencias.md')));
        $problemas = [];

        foreach ($docs->todos() as $ruta => $texto) {
            foreach ($this->citas($texto) as [$tipo, $numero, $posicion]) {
                if (Markdown::antesMenciona($texto, $posicion, 'CUMPLIMIENTO')) {
                    continue;
                }
                // «punto N» y «pregunta N» solo se comprueban dentro de docs/06 o si citan docs/06.
                if (in_array($tipo, ['punto', 'pregunta'], true) && $ruta !== 'docs/06-ley-21719.md'
                    && !Markdown::antesMenciona($texto, $posicion, 'docs/06')) {
                    continue;
                }
                if (!in_array($numero, $existen[$tipo], true)) {
                    $problemas[] = "$ruta:" . Markdown::lineaDe($texto, $posicion) . ": cita $tipo $numero, que no existe";
                }
            }
            if (preg_match_all('/docs\/00-inconsistencias\.md, fila (\d+)/', $texto, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[1] as [$numero, $posicion]) {
                    if (!in_array((int) $numero, $filas00, true)) {
                        $problemas[] = "$ruta:" . Markdown::lineaDe($texto, $posicion) . ": cita la fila $numero de docs/00, que no existe";
                    }
                }
            }
            if (preg_match_all('/\bdocs\/(?:gantt\/)?[\w\-]+\.md/', $texto, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as [$cita, $posicion]) {
                    if (!$docs->existe($cita)) {
                        $problemas[] = "$ruta:" . Markdown::lineaDe($texto, $posicion) . ": cita $cita, que no existe";
                    }
                }
            }
        }
        return Resultado::segun('referencias', $problemas);
    }

    /**
     * Cada cita «decisión 12», «decisiones 21 y 22», «pendiente 3», «punto 5», «pregunta 9».
     * @return list<array{string,int,int}> [tipo, número, posición]
     */
    private function citas(string $texto): array
    {
        $citas = [];
        $patron = '/\b(decisi(?:ón|ones)|pendiente|punto|pregunta) (\d+)(?:(?: y | e |, )(\d+))?/u';
        if (!preg_match_all($patron, $texto, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        foreach ($m as $c) {
            $tipo = str_starts_with($c[1][0], 'decisi') ? 'decisión' : $c[1][0];
            $citas[] = [$tipo, (int) $c[2][0], $c[0][1]];
            if (isset($c[3]) && $c[3][1] >= 0) {
                $citas[] = [$tipo, (int) $c[3][0], $c[0][1]];
            }
        }
        return $citas;
    }
}
