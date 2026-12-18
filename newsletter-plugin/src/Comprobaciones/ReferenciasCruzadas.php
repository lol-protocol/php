<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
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
        $indice = new Indice($docs);
        $problemas = [];
        foreach ($docs->todos() as $ruta => $texto) {
            $donde = static fn (int $posicion): string => $docs->ubicacion($ruta, $texto, $posicion);
            array_push(
                $problemas,
                ...$this->numerosInexistentes($ruta, $texto, $indice->porTipoDeCita(), $donde),
                ...$this->filasInexistentes($texto, $indice->filasDe00(), $donde),
                ...$this->archivosInexistentes($texto, $docs, $donde),
            );
        }
        return Resultado::segun('referencias', $problemas);
    }

    /**
     * «decisión N», «pendiente N», «punto N» y «pregunta N» que no existen.
     * @param array<string,list<int>> $existen
     * @return list<string>
     */
    private function numerosInexistentes(string $ruta, string $texto, array $existen, callable $donde): array
    {
        $problemas = [];
        foreach ($this->citas($texto) as [$tipo, $numero, $posicion]) {
            if (Markdown::antesMenciona($texto, $posicion, 'CUMPLIMIENTO')) {
                continue;
            }
            // «punto N» y «pregunta N» solo se comprueban dentro de docs/06 o si citan docs/06.
            if (in_array($tipo, ['punto', 'pregunta'], true) && $ruta !== Indice::D06
                && !Markdown::antesMenciona($texto, $posicion, 'docs/06')) {
                continue;
            }
            if (!in_array($numero, $existen[$tipo], true)) {
                $problemas[] = $donde($posicion) . ": cita $tipo $numero, que no existe";
            }
        }
        return $problemas;
    }

    /**
     * «docs/00-inconsistencias.md, fila N» con una fila que no existe.
     * @param list<int> $filas00
     * @return list<string>
     */
    private function filasInexistentes(string $texto, array $filas00, callable $donde): array
    {
        $problemas = [];
        foreach (Markdown::coincidencias('/docs\/00-inconsistencias\.md, fila (\d+)/', $texto, 1) as [$numero, $posicion]) {
            if (!in_array((int) $numero, $filas00, true)) {
                $problemas[] = $donde($posicion) . ": cita la fila $numero de docs/00, que no existe";
            }
        }
        return $problemas;
    }

    /** @return list<string> las rutas `docs/….md` citadas que no existen */
    private function archivosInexistentes(string $texto, Documentos $docs, callable $donde): array
    {
        $problemas = [];
        foreach (Markdown::coincidencias('/\bdocs\/(?:gantt\/)?[\w\-]+\.md/', $texto) as [$cita, $posicion]) {
            if (!$docs->existe($cita)) {
                $problemas[] = $donde($posicion) . ": cita $cita, que no existe";
            }
        }
        return $problemas;
    }

    /**
     * Cada cita «decisión 12», «decisiones 21 y 22», «pendiente 3», «punto 5», «pregunta 9».
     * @return list<array{string,int,int}> [tipo, número, posición]
     */
    private function citas(string $texto): array
    {
        $citas = [];
        $patron = '/\b(decisi(?:ón|ones)|pendientes?|puntos?|preguntas?) (\d+)(?:(?: y | e |, )(\d+))?/u';
        if (!preg_match_all($patron, $texto, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        foreach ($m as $c) {
            $tipo = str_starts_with($c[1][0], 'decisi') ? 'decisión' : rtrim($c[1][0], 's');
            $citas[] = [$tipo, (int) $c[2][0], $c[0][1]];
            if (isset($c[3]) && $c[3][1] >= 0) {
                $citas[] = [$tipo, (int) $c[3][0], $c[0][1]];
            }
        }
        return $citas;
    }
}
