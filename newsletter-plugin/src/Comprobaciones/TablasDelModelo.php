<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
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
        $indice = new Indice($docs);
        $modelo = $indice->tablasDelModelo();
        if ($modelo === []) {
            return Resultado::error('modelo_vacio', ['docs/02, §3: no se encontró ninguna tabla']);
        }
        $conPlazo = $indice->tablasConPlazo();

        return Resultado::segun('tablas', [
            ...Diferencias::faltantes($modelo, $conPlazo, '`%s` está en docs/02, §3 pero no tiene plazo en docs/01, §10'),
            ...Diferencias::faltantes($conPlazo, $modelo, '`%s` tiene plazo en docs/01, §10 pero no está en docs/02, §3'),
            ...Diferencias::faltantes($modelo, $indice->tablasEnRegistro(), '`%s` está en docs/02, §3 pero no aparece en el registro de docs/06, §1'),
        ]);
    }
}
