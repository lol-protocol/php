<?php

declare(strict_types=1);

namespace ParsingFbInMas;

use DefamatoryContentReview\Phonetic\PhoneticFolderRegistry;

/**
 * Propone qué registros de personas FALLECIDAS de dos fuentes distintas (Wikidata, WikiTree,
 * Find a Grave…) podrían ser la misma persona. Solo propone: nunca fusiona, y cada pareja
 * pide revisión humana.
 *
 * Por diseño no cruza personas que pueden estar vivas: un perfil de red social no se
 * empareja con registros de fallecidos ni con nada (ver PRIVACIDAD-Y-HONRA.md).
 * Usa el plegado fonético de `defamatory-content-review/` para que «Gonzalez» y «Gonsales»
 * coincidan.
 *
 * @phpstan-import-type Ficha from IndiceCruce
 * @phpstan-import-type FichaIndexada from IndiceCruce
 */
final class Cruce
{
    /** Partículas de nombres: no cuentan como coincidencia («de la Cruz» no hace parecidas a dos personas). */
    private const PARTICULAS = ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e', 'da', 'das', 'do', 'dos', 'di', 'du', 'le',
        'van', 'von', 'der', 'den', 'ten', 'ter', 'bin', 'ibn', 'al'];

    /** Lo que suma al puntaje cada indicio que no es el nombre. */
    private const EXTRA_NACIMIENTO = 0.2;
    private const EXTRA_LUGAR = 0.1;
    private const EXTRA_PARIENTE = 0.15;

    /** Con todos los indicios a favor no se suma más que esto (un poco por encima de 0.45, por el redondeo de los decimales). */
    private const MAXIMO_EXTRA = 0.4501;

    /**
     * Cruza dos listas de perfiles. Para archivos grandes conviene {@see indexar()} la fuente B y {@see cruzar()}
     * la A por separado: así A se lee de un generador, sin cargarla entera.
     *
     * @param iterable<array<string, mixed>> $a perfiles (la salida de `aArreglo()`)
     * @param iterable<array<string, mixed>> $b
     * @param string $idioma código de tres letras del plegado fonético (`spa`, `eng`…)
     * @return array{candidatos: list<array{a: array<string, mixed>, b: array<string, mixed>, puntaje: float, evidencia: list<string>, estado: string}>, excluidos_vivos: int}
     */
    public static function candidatos(iterable $a, iterable $b, string $idioma = 'spa', ?OpcionesCruce $opciones = null): array
    {
        $indice = self::indexar($b, $idioma);
        $vivosA = 0;
        $candidatos = self::cruzar($a, $indice, $idioma, $opciones ?? new OpcionesCruce(), $vivosA);

        return ['candidatos' => $candidatos, 'excluidos_vivos' => $indice->omitidos + $vivosA];
    }

    /**
     * Recuerda de la fuente B solo lo necesario para comparar (ver {@see IndiceCruce}). Los perfiles que pueden
     * estar vivos no entran: se cuentan en `omitidos`.
     *
     * @param iterable<array<string, mixed>> $b
     */
    public static function indexar(iterable $b, string $idioma = 'spa'): IndiceCruce
    {
        $indice = new IndiceCruce();
        foreach ($b as $perfil) {
            if (!self::fallecido($perfil)) {
                $indice->omitidos++;
                continue;
            }
            $ficha = self::ficha($perfil, $idioma);
            $posicion = count($indice->fichas);
            $indice->fichas[] = ['palabras' => array_fill_keys($ficha['palabras'], true), 'ref' => self::referencia($perfil)] + $ficha;
            foreach ($ficha['palabras'] as $palabra) {
                $indice->porPrimeroYOtra[$ficha['primero']][$palabra][] = $posicion;
            }
        }
        return $indice;
    }

    /**
     * Compara cada perfil de A contra el índice de B y devuelve las parejas candidatas, de mayor a menor puntaje.
     *
     * @param iterable<array<string, mixed>> $a
     * @param int $omitidosA se le suma cuántos perfiles de A se omitieron por poder estar vivos
     * @return list<array{a: array<string, mixed>, b: array<string, mixed>, puntaje: float, evidencia: list<string>, estado: string}>
     */
    public static function cruzar(iterable $a, IndiceCruce $indice, string $idioma, OpcionesCruce $opciones, int &$omitidosA = 0): array
    {
        $candidatos = [];
        foreach ($a as $perfil) {
            if (!self::fallecido($perfil)) {
                $omitidosA++;
                continue;
            }
            $x = self::ficha($perfil, $idioma);
            foreach (self::posiblesEn($indice, $x, $opciones) as $y) {
                $parecido = self::comparar($x, $y, $opciones);
                if ($parecido === null) {
                    continue;
                }
                $candidatos[] = [
                    'a' => self::referencia($perfil),
                    'b' => $y['ref'],
                    'puntaje' => round(min($parecido['puntaje'], 1.0), 2),
                    'evidencia' => $parecido['evidencia'],
                    'estado' => 'candidato: requiere revisión humana, no es una fusión',
                ];
            }
        }
        usort($candidatos, static fn (array $p, array $q): int => $q['puntaje'] <=> $p['puntaje']);

        return $candidatos;
    }

    /**
     * Las fichas de B que vale la pena comparar con $x: su nombre de pila está en el nombre de $x, y el de $x en el de
     * ellas («María de la Cruz» no es «José de la Cruz»). Con un nombre corriente son miles, así que las de nacimiento
     * lejano se descartan aquí, antes de comparar nada más.
     *
     * @param Ficha $x
     * @return \Generator<int, FichaIndexada>
     */
    private static function posiblesEn(IndiceCruce $indice, array $x, OpcionesCruce $opciones): \Generator
    {
        $anio = $x['anio'];
        foreach ($x['palabras'] as $palabra) {
            foreach (self::posicionesPorPrimero($indice, $x, $palabra, $opciones->palabrasMinimas) as $i) {
                $y = $indice->fichas[$i];
                if ($anio === null || $y['anio'] === null || abs($anio - $y['anio']) <= $opciones->maxAnios) {
                    yield $y;
                }
            }
        }
    }

    /**
     * Las posiciones, en orden, de las fichas de B cuyo nombre de pila es $palabra (una del nombre de $x) y que traen el
     * de $x. Si los dos nombres de pila son el mismo y hacen falta dos palabras en común, solo las que comparten además otra:
     * «José García» no se compara con todos los José.
     *
     * @param Ficha $x
     * @return list<int>
     */
    private static function posicionesPorPrimero(IndiceCruce $indice, array $x, string $palabra, int $palabrasMinimas): array
    {
        $porOtra = $indice->porPrimeroYOtra[$palabra] ?? [];
        if ($palabra !== $x['primero'] || $palabrasMinimas < 2) {
            return $porOtra[$x['primero']] ?? [];
        }
        $listas = [];
        foreach ($x['palabras'] as $otra) {
            if ($otra !== $palabra && isset($porOtra[$otra])) {
                $listas[] = $porOtra[$otra];
            }
        }
        if (count($listas) < 2) {
            return $listas[0] ?? [];
        }
        $juntas = array_unique(array_merge(...$listas));
        sort($juntas);
        return $juntas;
    }

    /**
     * Cuánto se parecen dos fichas y por qué, o null si no llegan a candidatas (pocas palabras en común o puntaje bajo; las
     * de nacimientos demasiado lejanos ya no llegan aquí, ver {@see posiblesEn()}). El puntaje puede pasar de 1.
     *
     * @param Ficha $x
     * @param FichaIndexada $y
     * @return array{puntaje: float, evidencia: list<string>}|null
     */
    private static function comparar(array $x, array $y, OpcionesCruce $opciones): ?array
    {
        $cuantas = 0;
        foreach ($x['palabras'] as $palabra) {
            if (isset($y['palabras'][$palabra])) {
                $cuantas++;
            }
        }
        $puntaje = $cuantas / (count($x['palabras']) + count($y['palabras']) - $cuantas);
        if ($cuantas < $opciones->palabrasMinimas || $puntaje + self::MAXIMO_EXTRA < $opciones->puntajeMinimo) {
            return null;
        }
        $evidencia = [$cuantas . ' palabras del nombre coinciden (plegado fonético)'];
        if ($x['anio'] !== null && $y['anio'] !== null && abs($x['anio'] - $y['anio']) <= 1) {
            $puntaje += self::EXTRA_NACIMIENTO;
            $evidencia[] = 'nacimientos con un año de diferencia o menos';
        }
        if (array_intersect($x['lugares'], $y['lugares']) !== []) {
            $puntaje += self::EXTRA_LUGAR;
            $evidencia[] = 'comparten una palabra de lugar';
        }
        if (array_intersect($x['parientes'], $y['parientes']) !== []) {
            $puntaje += self::EXTRA_PARIENTE;
            $evidencia[] = 'comparten un pariente por nombre';
        }
        return $puntaje < $opciones->puntajeMinimo ? null : ['puntaje' => $puntaje, 'evidencia' => $evidencia];
    }

    /**
     * @param array<string, mixed> $perfil
     */
    private static function fallecido(array $perfil): bool
    {
        return ($perfil['posiblemente_vivo'] ?? true) === false && ($perfil['muerte'] ?? null) !== null;
    }

    /**
     * @param array<string, mixed> $p
     * @return Ficha
     */
    private static function ficha(array $p, string $idioma): array
    {
        $anio = null;
        if (preg_match('/^(-?\d{4})/', Json::texto($p, 'nacimiento') ?? '', $m) === 1) {
            // Un año antes de nuestra era viene con signo («-0500»): sin leerlo, quedaba sin año y se cruzaba con cualquiera.
            $anio = (int) $m[1];
        }
        $palabras = self::plegar(Json::texto($p, 'nombre') ?? '', $idioma);

        // Parientes con nombre: «padre|palabras plegadas del nombre». Sin nombre (solo un identificador) no se compara.
        $parientes = [];
        foreach (Json::lista($p, 'parientes') as $pariente) {
            $nombre = Json::texto($pariente, 'nombre');
            $relacion = Json::texto($pariente, 'relacion');
            if ($nombre !== null && $relacion !== null && ($plegado = self::plegar($nombre, $idioma)) !== []) {
                $parientes[] = $relacion . '|' . implode(' ', $plegado);
            }
        }

        return [
            'palabras' => $palabras,
            'primero' => $palabras[0] ?? null,
            'anio' => $anio,
            'lugares' => self::lugarEspecifico(Json::texto($p, 'lugar_nacimiento') ?? '', $idioma),
            'parientes' => $parientes,
        ];
    }

    /**
     * Solo la parte más específica del lugar («Valparaíso» de «Valparaíso, Chile»). Un lugar que
     * es solo un país o una región no prueba nada, y un identificador de Wikidata (`Q2887`) se
     * compara entero.
     *
     * @return list<string>
     */
    private static function lugarEspecifico(string $lugar, string $idioma): array
    {
        $lugar = trim($lugar);
        if (Wikidata::esId($lugar)) {
            return [$lugar];
        }
        $partes = array_map('trim', explode(',', $lugar));
        return count($partes) < 2 ? [] : self::plegar($partes[0], $idioma);
    }

    /**
     * Palabras del texto sin partículas, plegadas fonéticamente y sin repetir, en orden.
     *
     * @return list<string>
     */
    private static function plegar(string $texto, string $idioma): array
    {
        $palabras = [];
        // Las tildes sueltas de un nombre en forma NFD («e» + U+0301) se quitan, solo tras una letra latina: la misma
        // persona en dos fuentes, una compuesta y otra descompuesta, no se cruzaba («José» y «José»).
        $minusculas = preg_replace('/(?<=\p{Latin})\p{Mn}+/u', '', mb_strtolower($texto)) ?? mb_strtolower($texto);
        // El apóstrofo (recto o tipográfico) se une a la palabra («O'Brien» = «OBrien»); lo demás que no sea letra, número ni
        // marca (guiones largos, paréntesis, comillas, barras…) separa: «Jean–Luc» y «(de Soto)» daban palabras pegadas a la puntuación.
        $minusculas = str_replace(["'", '’', 'ʼ'], '', $minusculas);
        foreach (preg_split('/[^\p{L}\p{N}\p{M}]+/u', $minusculas) ?: [] as $palabra) {
            if (mb_strlen($palabra) >= 2 && !in_array($palabra, self::PARTICULAS, true)) {
                $palabras[] = PhoneticFolderRegistry::fold($idioma, $palabra);
            }
        }
        return array_values(array_unique($palabras));
    }

    /**
     * @param array<string, mixed> $p
     * @return array<string, mixed>
     */
    private static function referencia(array $p): array
    {
        return ['red' => $p['red'] ?? null, 'url' => $p['url'] ?? null, 'nombre' => $p['nombre'] ?? null,
            'nacimiento' => $p['nacimiento'] ?? null, 'muerte' => $p['muerte'] ?? null];
    }
}
