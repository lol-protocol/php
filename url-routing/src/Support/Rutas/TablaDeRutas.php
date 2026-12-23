<?php

declare(strict_types=1);

namespace App\Support\Rutas;

use App\Support\Rutas\Tabla\SeccionDeSitio;

/**
 * docs/RUTAS.md, written from config/routes/*.php: every URL each site
 * answers, so the reference can't drift from what the router does
 * (RutasDocumentadasTest fails when it does). Regenerate it with
 * `php bin/rutas.php > docs/RUTAS.md`.
 */
final class TablaDeRutas
{
    use SeccionDeSitio;

    private const SITIOS = ['genealogy' => 'Genealogía', 'pos' => 'POS (Contrastocolor)'];

    public static function markdown(string $dirRutas): string
    {
        $md = "# Rutas\n\n"
            . "<!-- Generado por `php bin/rutas.php > docs/RUTAS.md` desde config/routes/*.php. No editar a mano. -->\n\n"
            . "## Gramática: la forma del primer segmento dice qué es\n\n"
            . "| Forma | Regex | Significa |\n|---|---|---|\n"
            . "| vacío | `^$` | inicio |\n"
            . "| `0` | `^0$` | cuenta |\n"
            . "| 1 letra | `^[a-z]$` | función del sistema (carrito, pago, búsqueda) |\n"
            . "| 2 letras | `^[a-z]{2}$` | país (ISO 3166-1); detrás, región y ciudad de 1-3 letras |\n"
            . "| 3 letras | `^[a-z]{3}$` | idioma (ISO 639-2): va en el subdominio, nunca en la ruta |\n"
            . "| 4+ letras | `^[a-z]{4,}$` | texto libre (p. ej. lo que se busca, detrás de `/b/{tipo}/`) |\n"
            . "| solo dígitos | `^\\d+$` | una entidad: la cantidad de dígitos dice el tipo; 1 dígito detrás de algo es una acción |\n"
            . "| con punto | `\\.` | un archivo: para buscadores (`robots.txt`, sitemaps) y el script de los listados (`/b.js`) |\n";

        foreach (self::SITIOS as $sitio => $nombre) {
            $md .= "\n" . self::sitio($nombre, require "{$dirRutas}/{$sitio}.php");
        }

        return $md;
    }
}
