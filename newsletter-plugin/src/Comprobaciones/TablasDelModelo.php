<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Markdown;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

/**
 * Cada tabla del modelo de datos (docs/02, §3) tiene su plazo de conservación (docs/01, §10) y su
 * fila en el registro de lo que se trata (docs/06, §1), y esos dos no nombran tablas que el modelo no tenga.
 */
final class TablasDelModelo implements Comprobacion
{
    public function nombre(): string
    {
        return 'tablas del modelo, plazos y registro';
    }

    public function ejecutar(Documentos $docs): Resultado
    {
        $modelo = $this->nombresDelModelo(Markdown::seccion($docs->texto(Indice::D02), '3.'));
        $conPlazo = $this->primerasCeldas(Markdown::seccion($docs->texto(Indice::D01), '10.'));
        $registro = Markdown::nombresDeTabla(Markdown::seccion($docs->texto(Indice::D06), '1.'));
        $problemas = [];

        if ($modelo === []) {
            return Resultado::error('modelo_vacio', ['docs/02, §3: no se encontró ninguna tabla']);
        }
        foreach (array_diff($modelo, $conPlazo) as $tabla) {
            $problemas[] = "`$tabla` está en docs/02, §3 pero no tiene plazo en docs/01, §10";
        }
        foreach (array_diff($conPlazo, $modelo) as $tabla) {
            $problemas[] = "`$tabla` tiene plazo en docs/01, §10 pero no está en docs/02, §3";
        }
        foreach (array_diff($modelo, $registro) as $tabla) {
            $problemas[] = "`$tabla` está en docs/02, §3 pero no aparece en el registro de docs/06, §1";
        }
        return Resultado::segun('tablas', $problemas);
    }

    /** @return list<string> */
    private function nombresDelModelo(string $seccion): array
    {
        preg_match_all('/^- `([a-z_]+)\(/m', $seccion, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Las tablas de la primera columna de la tabla de plazos (puede traer dos: «`send_log` y `profile_snapshot`»).
     * @return list<string>
     */
    private function primerasCeldas(string $seccion): array
    {
        $nombres = [];
        foreach (explode("\n", $seccion) as $linea) {
            if (!str_starts_with($linea, '| `')) {
                continue;
            }
            $celdas = Markdown::celdas($linea);
            array_push($nombres, ...Markdown::nombresDeTabla($celdas[0]));
        }
        return array_values(array_unique($nombres));
    }
}
