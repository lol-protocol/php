<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs\Comprobaciones;

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Modelo;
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
        $modelo = new Modelo($docs);
        $tablas = $modelo->tablasDelModelo();
        if ($tablas === []) {
            return Resultado::error('modelo_vacio', ['docs/02, §3: no se encontró ninguna tabla']);
        }
        $conPlazo = $modelo->tablasConPlazo();

        return Resultado::segun('tablas', [
            ...Diferencias::entre(
                $tablas,
                $conPlazo,
                '`%s` está en docs/02, §3 pero no tiene plazo en docs/01, §10',
                '`%s` tiene plazo en docs/01, §10 pero no está en docs/02, §3',
            ),
            ...Diferencias::entre(
                $tablas,
                $modelo->tablasEnRegistro(),
                '`%s` está en docs/02, §3 pero no aparece en el registro de docs/06, §1',
                '`%s` está en el registro de docs/06, §1 pero no está en docs/02, §3',
            ),
        ]);
    }
}
