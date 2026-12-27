<?php

declare(strict_types=1);

namespace App\Support\Rutas;

use App\Routing\{Canonica, ConfigValidator, Estrategias, MatchStrategy, Segmentos};
use App\Support\Rutas\Consultas\Tablas;

/**
 * URL Router: dispatches by the SHAPE of the first path segment, not by matching words (all digits: the digit count
 * selects the type; all letters: place hierarchy; an exact word: a reserved system path; a file name: robots.txt and
 * sitemaps). Every page has one canonical URL and any other spelling is a 301 to it; a second numeric segment selects
 * an action, and an unknown action or a segment beyond the type's shape is a 404, never a silent fall-back.
 *
 * The work is in App\Routing (Canonica, Redireccion, Resolucion, Controlador, Pista, Tipos, Palabras, Segmentos);
 * the grammar and its examples are in docs/URL_STRUCTURES.md. Numeric ids MUST be generated zero-padded to their
 * type's fixed width (see `enlace()`). despachar() always RETURNS the response body (never echoes it).
 */

class Router
{
    use Tablas;
    use Despacho;

    /** First path segment reserved for the account area on every site. */
    public const SEGMENTO_DE_CUENTA = '0';

    /** @var array<string, mixed> */
    protected $config = [];

    /** @var list<string> */
    protected $segments = [];

    /** @var list<string>|null palabras(), worked out once per loaded config */
    private ?array $palabras = null;

    /** @var list<MatchStrategy> */
    protected $strategies = [];

    public function __construct()
    {
        $this->segments = $this->leerSegmentos($_SERVER['REQUEST_URI'] ?? '/');
        $this->iniciarEstrategias();
    }

    protected function iniciarEstrategias(): void
    {
        $this->strategies = Estrategias::todas();
    }

    /** The canonical spelling of $uri, or null when it already is canonical (see Canonica). */
    public static function canonica(string $uri): ?string
    {
        return Canonica::de($uri);
    }

    /**
     * @return list<string>
     */
    protected function leerSegmentos(string $uri): array
    {
        return Segmentos::de($uri);
    }

    public function cargarConfig(string $configFile): void
    {
        $this->config = require $configFile;
        $this->palabras = null;
        ConfigValidator::validate($this->config);
    }
}
