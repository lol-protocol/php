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
 * «pregunta N» de docs/06, «fila N» de docs/00 y docs/06, y las rutas `docs/….md`.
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
        $porTipo = $indice->porTipoDeCita();
        $filas = $indice->filasPorDocumento();
        $problemas = [];
        foreach ($docs->todos() as $ruta => $texto) {
            foreach (Citas::deNumeros($texto) as [$tipo, $numero, $posicion]) {
                $existen = $tipo === 'fila'
                    ? $filas[Citas::documentoAntesDe($texto, $posicion) ?? Rutas::numero($ruta)] ?? null
                    : $porTipo[$tipo];
                if ($existen !== null && !in_array($numero, $existen, true) && self::seComprueba($tipo, $ruta, $texto, $posicion)) {
                    $problemas[] = $docs->ubicacion($ruta, $texto, $posicion) . ": cita $tipo $numero, que no existe";
                }
            }
            array_push($problemas, ...Referencias::inexistentes(
                $docs, $ruta, $texto, '/\bdocs\/(?:gantt\/)?[\w\-]+\.md/', 0, $docs->existe(...), 'cita %s, que no existe',
            ));
        }
        return Resultado::segun('referencias', $problemas);
    }

    /** Una cita cerca de «CUMPLIMIENTO» es de ese documento; «punto N» y «pregunta N» solo cuentan en docs/06 o si lo nombran. */
    private static function seComprueba(string $tipo, string $ruta, string $texto, int $posicion): bool
    {
        if (Markdown::antesMenciona($texto, $posicion, 'CUMPLIMIENTO')) {
            return false;
        }
        return !in_array($tipo, ['punto', 'pregunta'], true)
            || $ruta === Rutas::D06
            || Markdown::antesMenciona($texto, $posicion, 'docs/06');
    }
}
