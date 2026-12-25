<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/**
 * Lo que el cruce recuerda de la fuente B: por cada persona fallecida, solo lo que hace falta para
 * compararla (palabras plegadas del nombre, año, lugar, parientes con nombre) y una referencia corta. No
 * guarda el perfil entero, así que un archivo grande ocupa una fracción de lo que ocuparía en memoria.
 * Se llena con {@see Cruce::indexar()}.
 *
 * @phpstan-type Ficha array{palabras: list<string>, primero: ?string, anio: ?int, lugares: list<string>, parientes: list<string>}
 * @phpstan-type FichaIndexada array{palabras: array<string, true>, primero: ?string, anio: ?int, lugares: list<string>, parientes: list<string>, ref: array<string, mixed>}
 */
final class IndiceCruce
{
    /** @var list<FichaIndexada> */
    public array $fichas = [];

    /**
     * @var array<string, array<string, list<int>>> nombre de pila plegado => cada palabra de su nombre (también la de pila) =>
     *      posiciones en `$fichas`. Se indexa por el primer nombre porque el cruce exige que el de B esté en el nombre de A:
     *      así un apellido muy común no arrastra miles de comparaciones que luego se descartan. Y por una segunda palabra, porque
     *      casi siempre hacen falta dos en común: así tampoco las arrastra un nombre de pila muy común.
     */
    public array $porPrimeroYOtra = [];

    /** Cuántos perfiles se omitieron por poder estar vivos. */
    public int $omitidos = 0;
}
