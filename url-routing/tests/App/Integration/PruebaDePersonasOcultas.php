<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeSitio;

/**
 * Lo común de las pruebas de lo que un visitante no debe ver: los datos de las personas vivas y de las privadas, que
 * ninguna página puede nombrar, y la marca de «viva» de Carlos, que /{persona}/5/ cambia en la base que comparte toda
 * la clase (cada prueba que guarda la devuelve antes de terminar). Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
abstract class PruebaDePersonasOcultas extends PruebaDeSitio
{
    /** What must not reach a visitor: every way the demo has of saying who Carlos and Lucía are. */
    protected const DATOS_DE_VIVAS = ['Carlos', 'Lucía', 'García Martínez', '22 mar 1952', '9 ago 1955', '1952–', '1955–'];

    /** What must not reach a visitor: every way the demo has of saying who Manuel is, or of what he took part in. */
    protected const DATOS_PRIVADOS = [
        'Manuel', 'Ruiz Cano', '4 mar 1870', '19 ago 1944', '20 ago 1944', '10 may 1921',
        'despedir a su padrino', 'Acta de defunción de Manuel',
    ];

    protected const PRIVACIDAD_CARLOS = '/6128473108/5/';

    protected function marcaVivaDeCarlos(): mixed
    {
        $db = new Database('sqlite:' . self::$dir . '/genealogy.sqlite');

        return $db->fetchOne('SELECT viva FROM personas WHERE id = 6128473108')['viva'];
    }

    protected function restaurarMarcaDeCarlos(): void
    {
        (new Database('sqlite:' . self::$dir . '/genealogy.sqlite'))->execute('UPDATE personas SET viva = NULL WHERE id = 6128473108');
    }
}
