<?php

declare(strict_types=1);

namespace ParsingFbInMas;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Lee de una página guardada solo lo que el sitio pone para que otros lo lean:
 * las etiquetas `<meta>` (Open Graph y Twitter Cards), el `<link rel="canonical">`
 * y el JSON-LD de schema.org. No usa clases CSS ni la estructura de la página: eso
 * cambia sin aviso y casi todo se pinta con JavaScript.
 *
 * Del JSON-LD devuelve una lista blanca de campos. El correo y el teléfono, aunque
 * vengan, no salen de aquí.
 *
 * @phpstan-type Pagina array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>}
 */
final class Metadatos
{
    /**
     * @return Pagina
     */
    public static function leer(string $html): array
    {
        $doc = new DOMDocument();
        $anterior = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>' . self::aUtf8($html), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        $xp = new DOMXPath($doc);

        $meta = [];
        foreach (self::elementos($xp, '//meta[@content and (@property or @name)]') as $nodo) {
            $clave = strtolower($nodo->getAttribute('property') !== '' ? $nodo->getAttribute('property') : $nodo->getAttribute('name'));
            $valor = self::limpiar($nodo->getAttribute('content'));
            if ($clave !== '' && $valor !== '' && !isset($meta[$clave])) {
                $meta[$clave] = $valor;
            }
        }

        $canonica = null;
        foreach (self::elementos($xp, '//link[@rel="canonical" and @href]') as $nodo) {
            $canonica = trim($nodo->getAttribute('href'));
            break;
        }

        $titulo = null;
        foreach (self::elementos($xp, '//title') as $nodo) {
            $titulo = self::limpiar($nodo->textContent);
            break;
        }

        $persona = null;
        foreach (self::elementos($xp, '//script[@type="application/ld+json"]') as $nodo) {
            $json = json_decode(self::sinCdata($nodo->textContent), true);
            if (is_array($json) && ($p = self::buscarPersona($json)) !== null) {
                $persona = self::filtrarPersona($p);
                break;
            }
        }

        $persona ??= self::microdatos($xp);

        return ['meta' => $meta, 'canonica' => $canonica, 'titulo' => $titulo, 'persona' => $persona];
    }

    /**
     * El JSON de un bloque `ld+json` sin la envoltura `//<![CDATA[ … //]]>` (o con comentario de bloque) que algunos
     * sitios le ponen para que valide como XHTML; con ella `json_decode` falla y la persona se perdía en silencio.
     */
    private static function sinCdata(string $texto): string
    {
        $texto = (string) preg_replace('~^\s*(?://|/\*)?\s*<!\[CDATA\[\s*(?:\*/)?~', '', $texto);
        return (string) preg_replace('~(?://|/\*)?\s*\]\]>\s*(?:\*/)?\s*$~', '', $texto);
    }

    /**
     * El HTML en UTF-8. Si ya lo es, no se toca. Una página guardada en otra codificación (un blog viejo en Latin-1,
     * Windows-1252 o Windows-1251, con o sin `<meta charset>`) se pasa desde la que declara, o desde Windows-1252 si no declara
     * ninguna: sin esto «José» salía como «JosÃ». Si declara UTF-8 pero trae algún byte malo (un archivo cortado),
     * solo se sustituyen esos bytes.
     */
    private static function aUtf8(string $html): string
    {
        // Ya en UTF-8, lo que declare la página deja de valer (libxml haría caso al `<meta charset>` y lo decodificaría otra vez).
        $sinDeclarar = static fn (string $t): string => (string) preg_replace('/(<meta[^>]+charset\s*=\s*["\']?\s*)[\w-]+/i', '${1}utf-8', $t);
        if (mb_check_encoding($html, 'UTF-8')) {
            return $sinDeclarar($html);
        }
        $declarada = preg_match('/<meta[^>]+charset\s*=\s*["\']?\s*([\w-]+)/i', $html, $m) === 1 ? strtolower($m[1]) : null;
        if ($declarada === 'utf-8' || $declarada === 'utf8') {
            return $sinDeclarar((string) mb_scrub($html, 'UTF-8'));
        }
        $origen = 'Windows-1252';
        if ($declarada !== null && !in_array($declarada, ['iso-8859-1', 'latin1', 'windows-1252', 'cp1252'], true)) {
            foreach (mb_list_encodings() as $codificacion) {
                if (strtolower($codificacion) === $declarada) {
                    $origen = $codificacion;
                    break;
                }
            }
        }
        return $sinDeclarar((string) mb_convert_encoding($html, 'UTF-8', $origen));
    }

    /**
     * Los elementos que devuelve una consulta XPath, en orden. `DOMXPath::query()` puede devolver
     * `false` o nodos que no son elementos (texto, atributos): aquí se descartan.
     *
     * @return list<DOMElement>
     */
    private static function elementos(DOMXPath $xp, string $consulta, ?DOMElement $contexto = null): array
    {
        $nodos = $xp->query($consulta, $contexto);
        $salida = [];
        foreach ($nodos === false ? [] : $nodos as $nodo) {
            if ($nodo instanceof DOMElement) {
                $salida[] = $nodo;
            }
        }
        return $salida;
    }

    /**
     * Decodifica las entidades y junta los espacios. Los valores que salen del DOM ya vienen decodificados una vez, así que esto
     * es una segunda pasada: a propósito, porque hay páginas que escriben dos veces la entidad («O&amp;#39;Brien») y un nombre
     * con apóstrofo vale más que un «&amp;lt;» literal, que casi no aparece en un nombre.
     */
    public static function limpiar(string $texto): string
    {
        $texto = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = (string) preg_replace('/\s+/u', ' ', $texto);
        return trim($texto);
    }

    /**
     * Si el `@type` de JSON-LD es una persona: `Person`, pero también `schema:Person` y `https://schema.org/Person`, que
     * son el mismo tipo escrito con su prefijo o su dirección completa, solo o dentro de una lista.
     */
    private static function esPersona(mixed $tipo): bool
    {
        foreach (is_array($tipo) ? $tipo : [$tipo] as $t) {
            if (is_string($t) && preg_match('~(?:^|[/:#])Person$~', $t) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<mixed> $nodo
     * @return ?array<mixed>
     */
    private static function buscarPersona(array $nodo): ?array
    {
        if (self::esPersona($nodo['@type'] ?? null)) {
            return $nodo;
        }
        foreach ($nodo as $hijo) {
            if (is_array($hijo) && ($p = self::buscarPersona($hijo)) !== null) {
                return $p;
            }
        }
        return null;
    }

    /**
     * Persona en microdatos (`itemtype=…schema.org/Person`, `itemprop=…`), que usan sitios de
     * genealogía como WikiTree y Find a Grave. Solo cuentan las propiedades de esa persona,
     * no las de un objeto anidado (un lugar con su propio `name`).
     *
     * @return ?array<string, string>
     */
    private static function microdatos(DOMXPath $xp): ?array
    {
        foreach (self::elementos($xp, '//*[@itemscope and contains(@itemtype, "schema.org/Person")]') as $raiz) {
            $p = [];
            foreach (self::elementos($xp, './/*[@itemprop]', $raiz) as $nodo) {
                // Solo cuentan las propiedades cuyo dueño más cercano es esta persona.
                $dueno = self::elementos($xp, 'ancestor::*[@itemscope][1]', $nodo)[0] ?? null;
                if ($dueno === null || !$dueno->isSameNode($raiz)) {
                    continue;
                }
                $prop = $nodo->getAttribute('itemprop');
                if (isset($p[$prop])) {
                    continue;
                }
                $valor = $nodo->getAttribute('content') !== '' ? $nodo->getAttribute('content')
                    : ($nodo->getAttribute('datetime') !== '' ? $nodo->getAttribute('datetime') : $nodo->textContent);
                $p[$prop] = self::limpiar($valor);
            }
            if ($p !== []) {
                $p['@type'] = 'Person';
                return self::filtrarPersona($p);
            }
        }
        return null;
    }

    /**
     * El texto de un valor de JSON-LD: una cadena, un objeto de valor (`{"@value": "Ana"}`) o una lista de esas cosas
     * (la primera que tenga texto). Null si no hay texto.
     */
    private static function cadena(mixed $valor): ?string
    {
        if (is_string($valor)) {
            $texto = self::limpiar($valor);
            return $texto === '' ? null : $texto;
        }
        if (is_array($valor)) {
            foreach (array_key_exists('@value', $valor) ? [$valor['@value']] : $valor as $parte) {
                if (!is_array($parte) && ($texto = self::cadena($parte)) !== null) {
                    return $texto;
                }
            }
        }
        return null;
    }

    private static function lugar(mixed $valor): string
    {
        if (is_string($valor)) {
            return self::limpiar($valor);
        }
        if (is_array($valor)) {
            $nombre = Json::texto($valor, 'name');
            if ($nombre !== null) {
                return self::limpiar($nombre);
            }
            $partes = [];
            foreach (['addressLocality', 'addressRegion', 'addressCountry'] as $campo) {
                $v = Json::texto($valor, 'address', $campo) ?? Json::texto($valor, $campo);
                if ($v !== null && self::limpiar($v) !== '') {
                    $partes[] = self::limpiar($v);
                }
            }
            return implode(', ', $partes);
        }
        return '';
    }

    /**
     * @param array<mixed> $p
     * @return array<string, string>
     */
    private static function filtrarPersona(array $p): array
    {
        $salida = [];
        foreach (['name' => 'nombre', 'jobTitle' => 'titular', 'description' => 'descripcion', 'url' => 'url'] as $origen => $destino) {
            $texto = self::cadena($p[$origen] ?? null);
            if ($texto !== null) {
                $salida[$destino] = $texto;
            }
        }
        // Muchas páginas dan `givenName` y `familyName` en vez de `name`.
        if (!isset($salida['nombre'])) {
            $partes = array_filter(array_map(static fn (string $campo): ?string => self::cadena($p[$campo] ?? null), ['givenName', 'additionalName', 'familyName']));
            if ($partes !== []) {
                $salida['nombre'] = implode(' ', $partes);
            }
        }
        $lugar = self::lugar($p['address'] ?? null);
        if ($lugar !== '') {
            $salida['lugar'] = $lugar;
        }

        // Fechas y lugares de vida y muerte: solo si la fuente da fecha de muerte.
        $muerte = Fechas::normalizar(is_string($p['deathDate'] ?? null) ? $p['deathDate'] : null);
        if ($muerte !== null) {
            $salida['muerte'] = $muerte;
            foreach (['birthDate' => 'nacimiento'] as $origen => $destino) {
                $f = Fechas::normalizar(is_string($p[$origen] ?? null) ? $p[$origen] : null);
                if ($f !== null) {
                    $salida[$destino] = $f;
                }
            }
            foreach (['birthPlace' => 'lugar_nacimiento', 'deathPlace' => 'lugar_muerte'] as $origen => $destino) {
                $l = self::lugar($p[$origen] ?? null);
                if ($l !== '') {
                    $salida[$destino] = $l;
                }
            }
        }
        return $salida;
    }
}
