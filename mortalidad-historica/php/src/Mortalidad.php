<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/ConsultasDeCausas.php';
require_once __DIR__ . '/ConsultasDeEdades.php';
require_once __DIR__ . '/ConsultasDeEpidemias.php';
require_once __DIR__ . '/ConsultasDeEsperanza.php';
require_once __DIR__ . '/ConsultasDeSeries.php';
require_once __DIR__ . '/Causas.php';
require_once __DIR__ . '/EdadesDeMuerte.php';
require_once __DIR__ . '/Epidemias.php';
require_once __DIR__ . '/Esperanza.php';
require_once __DIR__ . '/Inglaterra.php';
require_once __DIR__ . '/Londres.php';
require_once __DIR__ . '/Perfiles.php';
require_once __DIR__ . '/Tablas.php';

use RuntimeException;

/**
 * Port a PHP de consultas.py: causas de defunción históricas, epidemias, registro civil, esperanza de vida y
 * muertes en Londres, leídas de datos/*.csv. Devuelve las mismas respuestas que Python: lo comprueba
 * pruebas/ejecutar.php con datos/vectores.json, que genera generar_tabla.py con consultas.py.
 *
 * Ninguna función recibe una persona, una ficha ni un origen: trabajan con términos, años y regiones. Las que
 * hablan de causas devuelven correspondencias posibles de un **término** con su confianza, no diagnósticos.
 *
 * Necesita las extensiones mbstring e intl (para plegar mayúsculas y quitar tildes). Una instancia lee cada CSV
 * una vez y lo guarda; como las consultas de Python, lanza InvalidArgumentException ante una entrada no válida
 * (TypeError si el tipo es otro, con strict_types).
 *
 * Es la fachada: cada consulta la hace una clase interna por tema (Causas, Epidemias, Esperanza, EdadesDeMuerte, Londres e
 * Inglaterra, que siguen a los módulos consultas_*.py), y todas comparten la caché de CSV de Tablas. Las firmas públicas,
 * con su documentación, están en los traits ConsultasDe*.php (uno por tema); aquí quedan las constantes y el constructor.
 */
final class Mortalidad
{
    use ConsultasDeCausas;
    use ConsultasDeEdades;
    use ConsultasDeEpidemias;
    use ConsultasDeEsperanza;
    use ConsultasDeSeries;

    public const IDIOMAS = Causas::IDIOMAS;

    public const REGIONES = Epidemias::REGIONES;

    public const SEXOS = Esperanza::SEXOS;

    /** @param string|null $carpetaDeDatos Carpeta con los CSV; por omisión, la datos/ del proyecto. */
    public function __construct(?string $carpetaDeDatos = null)
    {
        $tablas = new Tablas($carpetaDeDatos ?? __DIR__ . '/../../datos');
        if (!extension_loaded('intl') || !extension_loaded('mbstring')) {
            throw new RuntimeException('Mortalidad necesita las extensiones intl y mbstring.');
        }
        $this->causas = new Causas($tablas);
        $this->epidemias = new Epidemias($tablas);
        $this->esperanza = new Esperanza($tablas);
        $this->edades = new EdadesDeMuerte(new Perfiles($tablas));
        $this->londres = new Londres($tablas);
        $this->inglaterra = new Inglaterra($tablas);
    }
}
