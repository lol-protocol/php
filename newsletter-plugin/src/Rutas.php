<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Las rutas (relativas a `newsletter-plugin/`) de los documentos que el comprobador lee por nombre. */
final class Rutas
{
    public const D00 = 'docs/00-inconsistencias.md';
    public const D01 = 'docs/01-politicas.md';
    public const D02 = 'docs/02-diseno-funcional.md';
    public const D05 = 'docs/05-riesgos-y-pendientes.md';
    public const D06 = 'docs/06-ley-21719.md';

    /** El número de un documento de `docs/` («docs/06-ley-21719.md» → «06»), o cadena vacía si no lleva. */
    public static function numero(string $ruta): string
    {
        return Markdown::coincidencias('/^docs\/(\d\d)-/', $ruta, 1)[0][0] ?? '';
    }
}
