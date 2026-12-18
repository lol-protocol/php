<?php

declare(strict_types=1);

namespace App\Support\Rutas;

use App\Routing\{Canonica, ConfigValidator, Controlador, Estrategias, MatchStrategy, Palabras, Pista, Redireccion, Resolucion, Respuestas, Segmentos, Tipos};
use App\Support\Rutas\Consultas\Tablas;

/**
 * URL Router: dispatches by the SHAPE of the first path segment, not by matching words (all digits: the digit count
 * selects the type; all letters: place hierarchy; an exact word: a reserved system path; a file name: robots.txt and
 * sitemaps). Every page has one canonical URL and any other spelling is a 301 to it; a second numeric segment selects
 * an action, and an unknown action or a segment beyond the type's shape is a 404, never a silent fall-back.
 *
 * The work is in App\Routing (Canonica, Redireccion, Resolucion, Controlador, Pista, Tipos, Palabras, Segmentos);
 * the grammar and its examples are in docs/URL_STRUCTURES.md. Numeric ids MUST be generated zero-padded to their
 * type's fixed width (see `enlace()`). dispatch() always RETURNS the response body (never echoes it).
 */

class Router
{
    use Tablas;

    /** First path segment reserved for the account area on every site. */
    public const ACCOUNT_SEGMENT = '0';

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
        $this->segments = $this->parseSegments($_SERVER['REQUEST_URI'] ?? '/');
        $this->initializeStrategies();
    }

    protected function initializeStrategies(): void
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
    protected function parseSegments(string $uri): array
    {
        return Segmentos::de($uri);
    }

    public function loadConfig(string $configFile): void
    {
        $this->config = require $configFile;
        $this->palabras = null;
        ConfigValidator::validate($this->config);
    }

    public function dispatch(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $destino = Redireccion::destino($this->config, $this->segments, $_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);
        if ($destino !== null) {
            http_response_code(301);
            header("Location: {$destino}");
            return '';
        }

        $match = $this->resolve();
        if (!$match) {
            return $this->handleNotFound();
        }
        if ($this->noindex()) {
            header('X-Robots-Tag: noindex');
        }

        // An id whose check digit does not add up was mistyped or invented: a 404 that needs no query.
        if (isset($match['params']['id'])
            && array_filter([(string)$match['params']['id'], ...array_map('strval', $match['params']['filtros'] ?? [])], fn(string $id): bool => Tipos::digitoNoCoincide($this->config, $id)) !== []) {
            return $this->handleNotFound();
        }

        return $this->callController($match);
    }

    /**
     * @return array{controller: string, method: string, params: array<string, mixed>}|null
     */
    protected function resolve(): array|null
    {
        return Resolucion::de($this->segments, $this->config, $this->strategies);
    }

    /**
     * @param array{controller: string, method: string, params: array<string, mixed>} $match
     */
    protected function callController(array $match): string
    {
        return Controlador::llamar($match, $this->config, fn(string $detalle): string => $this->handleError($detalle));
    }

    protected function handleNotFound(): string
    {
        return Respuestas::noEncontrada($this->segments, $this->config);
    }

    protected function handleError(string $detail): string
    {
        return Respuestas::error($detail);
    }
}
