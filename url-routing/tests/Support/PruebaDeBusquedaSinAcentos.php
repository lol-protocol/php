<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repositories\Repository;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Lo común de las pruebas de BusquedaSinAcentos: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeBusquedaSinAcentos extends TestCase
{
    /** Stored surnames, by id (grupos.id is six digits). */
    protected const APELLIDOS = [
        100001 => 'Åberg',
        100002 => 'Łukasz',
        100003 => 'Søren',
        100004 => 'Dvořák',
        100005 => 'Şahin',
        100006 => 'Müller',
        100007 => 'García',
        100008 => "Garci\u{0301}a",
        100009 => 'Nuñez',
        100010 => 'NUÑEZ',
        100011 => 'İnce',
        100012 => 'Kowalski',
        100013 => 'Čorić',
        100014 => 'Ștefan',
        100015 => 'Haapāla',
        100016 => "S\u{0326}erban",
        100017 => 'Ķirsons',
        100018 => 'Ľuboš',
        100019 => 'Žilinskįs',
        100020 => 'Ġużeppi',
    ];

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    /** @return array<string, array{string, list<int>}> what is typed => the ids it must find */
    public static function busquedas(): array
    {
        return [
            'å' => ['aberg', [100001]],
            'Å escrita en mayúscula' => ['ÅBERG', [100001]],
            'ł' => ['lukasz', [100002]],
            'Ł en mayúscula' => ['ŁUKASZ', [100002]],
            'ø' => ['soren', [100003]],
            'ř y á' => ['dvorak', [100004]],
            'ş' => ['sahin', [100005]],
            'ü' => ['muller', [100006]],
            'García, con y sin acento' => ['garcia', [100007, 100008]],
            'García escrito con la tilde aparte' => ["Garci\u{0301}a", [100007, 100008]],
            'García con tilde' => ['GARCÍA', [100007, 100008]],
            'ñ en minúscula y mayúscula' => ['nunez', [100009, 100010]],
            'Ñ escrita' => ['NUÑEZ', [100009, 100010]],
            'İ con punto' => ['ince', [100011]],
            'solo ASCII' => ['kowalski', [100012]],
            'parte del apellido' => ['owal', [100012]],
            'č, ć' => ['coric', [100013]],
            'ș' => ['stefan', [100014]],
            'ā' => ['haapala', [100015]],
            'ș con la coma aparte' => ['serban', [100016]],
            'ș de un solo carácter encuentra la coma aparte' => ['Șerban', [100016]],
            'ķ, letón' => ['kirsons', [100017]],
            'ľ, eslovaco' => ['lubos', [100018]],
            'į, lituano' => ['zilinskis', [100019]],
            'ġ, maltés' => ['guzeppi', [100020]],
            'el % no es comodín' => ['%', []],
            'sin coincidencia' => ['zzz', []],
        ];
    }

    /** @return array<string, string> */
    protected static function acentos(): array
    {
        return (new \ReflectionClassConstant(Repository::class, 'ACENTOS'))->getValue();
    }
}
