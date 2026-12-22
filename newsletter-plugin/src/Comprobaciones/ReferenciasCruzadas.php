<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Citas;
use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
use LolProtocol\NewsletterPlugin\Docs\Referencias;
use LolProtocol\NewsletterPlugin\Docs\Resultado;
use LolProtocol\NewsletterPlugin\Docs\Rutas;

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
        $filas00 = $indice->filasDe00();
        $existen = $indice->porTipoDeCita();
        $citaFila = '/' . preg_quote(Rutas::D00, '/') . ', fila (\d+)/';
        $problemas = [];
        foreach ($docs->todos() as $ruta => $texto) {
            array_push(
                $problemas,
                ...$this->numerosInexistentes($docs, $ruta, $texto, $existen),
                ...Referencias::inexistentes(
                    $docs, $ruta, $texto, $citaFila, 1,
                    static fn (string $fila): bool => in_array((int) $fila, $filas00, true),
                    'cita la fila %s de docs/00, que no existe',
                ),
                ...Referencias::inexistentes(
                    $docs, $ruta, $texto, '/\bdocs\/(?:gantt\/)?[\w\-]+\.md/', 0,
                    $docs->existe(...),
                    'cita %s, que no existe',
                ),
            );
        }
        return Resultado::segun('referencias', $problemas);
    }

    /**
     * «decisión N», «pendiente N», «punto N» y «pregunta N» que no existen.
     * @param array<string,list<int>> $existen
     * @return list<string>
     */
    private function numerosInexistentes(Documentos $docs, string $ruta, string $texto, array $existen): array
    {
        $problemas = [];
        foreach (Citas::deNumeros($texto) as [$tipo, $numero, $posicion]) {
            if (Markdown::antesMenciona($texto, $posicion, 'CUMPLIMIENTO')) {
                continue;
            }
            // «punto N» y «pregunta N» solo se comprueban dentro de docs/06 o si citan docs/06.
            if (in_array($tipo, ['punto', 'pregunta'], true) && $ruta !== Rutas::D06
                && !Markdown::antesMenciona($texto, $posicion, 'docs/06')) {
                continue;
            }
            if (!in_array($numero, $existen[$tipo], true)) {
                $problemas[] = $docs->ubicacion($ruta, $texto, $posicion) . ": cita $tipo $numero, que no existe";
            }
        }
        return $problemas;
    }
}
