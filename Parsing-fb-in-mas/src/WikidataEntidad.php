<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/**
 * Lo que se lee de UNA entidad del volcado de Wikidata (el objeto JSON de una línea): la persona, sus fechas y sus
 * textos. Recorrer el volcado y resolver nombres es cosa de {@see Wikidata}.
 */
final class WikidataEntidad
{
    private const PARENTESCOS = ['P22' => 'padre', 'P25' => 'madre', 'P26' => 'cónyuge', 'P40' => 'hijo'];

    /**
     * @param array<mixed> $e una entidad del volcado
     */
    public static function persona(array $e, ?string $pais = null, ?string $capturado = null): ?Perfil
    {
        $id = $e['id'] ?? null;
        if (!is_string($id) || !in_array('Q5', self::ids($e, 'P31'), true)) {
            return null;
        }
        $muerte = self::fecha($e, 'P570');
        if ($muerte === null) {
            return null;
        }
        if ($pais !== null && !in_array($pais, self::ids($e, 'P27'), true)) {
            return null;
        }
        $parientes = [];
        foreach (self::PARENTESCOS as $propiedad => $relacion) {
            foreach (self::ids($e, $propiedad) as $pariente) {
                $parientes[] = ['relacion' => $relacion, 'nombre' => null, 'id' => $pariente];
            }
        }
        $lugarNacimiento = self::ids($e, 'P19')[0] ?? null;
        $lugarMuerte = self::ids($e, 'P20')[0] ?? null;
        $avisos = ['lugares y parientes son identificadores de Wikidata, sin resolver'];
        if ($capturado === null) {
            $avisos[] = 'sin fecha de captura: anótala al citar la fuente (la del volcado)';
        }

        return new Perfil(
            'wikidata',
            'https://www.wikidata.org/wiki/' . $id,
            $id,
            self::texto($e, 'labels'),
            null,
            null,
            self::texto($e, 'descriptions'),
            $capturado,
            $avisos,
            self::fecha($e, 'P569'),
            $muerte,
            $lugarNacimiento,
            $lugarMuerte,
            $parientes,
        );
    }

    /**
     * @param array<mixed> $e
     * @return list<string>
     */
    private static function ids(array $e, string $propiedad): array
    {
        $ids = [];
        foreach (self::declaraciones($e, $propiedad) as $d) {
            $id = Json::texto($d, 'mainsnak', 'datavalue', 'value', 'id');
            if ($id !== null) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Fecha del primer valor que no esté marcado como obsoleto, con la precisión que trae
     * Wikidata: día (11), mes (10) o año (9 o menos).
     *
     * @param array<mixed> $e
     */
    public static function fecha(array $e, string $propiedad): ?string
    {
        // Wikidata vale la declaración de mejor rango: si alguna es «preferred», solo esas (una fecha en disputa
        // trae dos y la buena va marcada), y si no, las normales en su orden.
        $declaraciones = self::declaraciones($e, $propiedad);
        $preferidas = array_values(array_filter($declaraciones, static fn (array $d): bool => Json::texto($d, 'rank') === 'preferred'));
        foreach ($preferidas !== [] ? $preferidas : $declaraciones as $d) {
            $hora = Json::texto($d, 'mainsnak', 'datavalue', 'value', 'time');
            if ($hora === null || preg_match('/^([+-])(\d{1,})-(\d{2})-(\d{2})T/', $hora, $m) !== 1) {
                continue;
            }
            $p = Json::en($d, 'mainsnak', 'datavalue', 'value', 'precision');
            $precision = is_int($p) ? $p : 9;
            if ($precision < 9) {
                // Una década, un siglo o un milenio (precisión 8, 7, 6…) no es un año: «1800» para «siglo XIX» sería inventar
                // una fecha, y el cruce la compararía como si fuera exacta.
                continue;
            }
            // Una fecha de relleno («+0000-00-00», mes 13) no prueba una muerte: se valida igual que las de las demás fuentes
            // ({@see Fechas}), con el año sin signo. Un año de más de cuatro cifras no es una fecha de una persona.
            $abs = ltrim($m[2], '0') === '' ? '0' : ltrim($m[2], '0');
            $fecha = strlen($abs) > 4 ? null : Fechas::normalizar(str_pad($abs, 4, '0', STR_PAD_LEFT) . "-$m[3]-$m[4]");
            if ($fecha === null) {
                continue;
            }
            // El recorte por precisión: día (11), mes (10) o año.
            return ($m[1] === '-' ? '-' : '') . substr($fecha, 0, $precision >= 11 ? 10 : ($precision >= 10 ? 7 : 4));
        }
        return null;
    }

    /**
     * @param array<mixed> $e
     * @return list<array<mixed>>
     */
    private static function declaraciones(array $e, string $propiedad): array
    {
        $salida = [];
        $lista = Json::en($e, 'claims', $propiedad);
        if (is_array($lista)) {
            foreach ($lista as $d) {
                if (is_array($d) && Json::texto($d, 'rank') !== 'deprecated') {
                    $salida[] = $d;
                }
            }
        }
        return $salida;
    }

    /**
     * Etiqueta o descripción: en español, si no en inglés, si no en `mul` (el código con que Wikidata guarda hoy el
     * nombre que vale para todos los idiomas: p. ej. «Douglas Adams» no tiene etiqueta `es` ni `en`, solo `mul`),
     * si no la primera que haya. Sin `mul`, «la primera» era la árabe y el nombre salía en otra escritura.
     *
     * @param array<mixed> $e
     */
    public static function texto(array $e, string $campo): ?string
    {
        $m = Json::en($e, $campo);
        if (!is_array($m)) {
            return null;
        }
        foreach (['es', 'en', 'mul'] as $idioma) {
            $texto = Json::texto($m, $idioma, 'value');
            if ($texto !== null) {
                return $texto;
            }
        }
        return Json::texto(reset($m), 'value');
    }
}
