<?php

declare(strict_types=1);

namespace ParsingFbInMas;

use ParsingFbInMas\Analizador\Campos;
use ParsingFbInMas\Analizador\Direccion;

/**
 * Base de los analizadores. Recibe el HTML de una página que la persona ya guardó:
 * ningún analizador descarga nada, inicia sesión ni sigue enlaces.
 *
 * @phpstan-import-type Pagina from Metadatos
 */
abstract class Analizador
{
    use Campos;
    use Direccion;

    /** Nombre corto de la red: `facebook`, `linkedin`, `twitter`… Cada analizador pone el suyo. */
    public const string RED = '';

    /**
     * Dominios de la red (sin `www.`): `twitter.com`, `x.com`… Vacío si no hay uno que la identifique: entonces el
     * analizador redefine {@see reconoce()}.
     *
     * @var list<string>
     */
    public const array DOMINIOS = [];

    /**
     * Primeros segmentos de la ruta que no son el nombre de un usuario (`p`, `home`, `people`…), en minúsculas.
     *
     * @var list<string>
     */
    protected const array RESERVADOS = [];

    /**
     * Expresiones (sin delimitadores) que, contra la RUTA de la dirección, dicen que la página es una publicación
     * (un tuit, un video, un `/p/…`) y no un perfil.
     *
     * @var list<string>
     */
    protected const array PUBLICACIONES = [];

    /**
     * Dominios donde TODA página es una publicación (el acortador `youtu.be`).
     *
     * @var list<string>
     */
    protected const array DOMINIOS_DE_PUBLICACION = [];

    private const int LARGO_MAXIMO_DESCRIPCION = 500;

    /**
     * Completa los campos propios de la red a partir de lo que leyó {@see Metadatos}.
     *
     * @param Pagina $d
     * @param ?string $url dirección de la página, si se conoce
     * @return array{usuario?: ?string, nombre?: ?string, titular?: ?string, lugar?: ?string, descripcion?: ?string, nacimiento?: ?string, muerte?: ?string, lugar_nacimiento?: ?string, lugar_muerte?: ?string}
     */
    abstract protected function extraer(array $d, ?string $url): array;

    /**
     * @param Pagina $d
     */
    public function reconoce(array $d): bool
    {
        $host = self::host(self::urlDe($d));
        if ($host === null) {
            return false;
        }
        foreach (static::DOMINIOS as $dominio) {
            if ($host === $dominio || str_ends_with($host, '.' . $dominio)) {
                return true;
            }
        }
        return false;
    }

    public function analizar(string $html, ?string $capturado = null, bool $revisar = true): Perfil
    {
        return $this->desdeMetadatos(Metadatos::leer($html), $capturado, $revisar);
    }

    /**
     * @param Pagina $d
     */
    public function desdeMetadatos(array $d, ?string $capturado = null, bool $revisar = true): Perfil
    {
        $url = self::urlDe($d);
        $c = $this->extraer($d, $url);

        // De una publicación no se guarda ningún texto: ni la descripción ni el nombre ni el titular ni el lugar, porque el
        // título de la página suele ser el texto de la publicación («Ana on X: "mi número es…"»). Queda la URL y el usuario.
        $publicacion = $this->esPublicacion($url);
        if ($publicacion) {
            unset($c['nombre'], $c['titular'], $c['lugar'], $c['descripcion']);
        }
        $nombre = self::textoLimpio($c['nombre'] ?? null);
        $titular = self::textoLimpio($c['titular'] ?? null);
        $descripcion = self::recortar(self::textoLimpio($c['descripcion'] ?? null));

        $usuario = self::textoLimpio($c['usuario'] ?? null);
        $avisos = $this->avisosDeLaPagina($url, $capturado, $publicacion, $nombre, $usuario);
        // Sin texto no hay nada que revisar: ni se llama al filtro (que cuesta unos 5 ms por texto) ni se avisa de su falta.
        $texto = implode("\n", array_filter([$titular, $descripcion]));
        $marcas = $revisar && $texto !== '' ? Revision::marcas($texto) : [];
        if ($revisar && $texto !== '' && !Revision::hayFiltro()) {
            $avisos[] = 'sin filtro de difamación (falta ../defamatory-content-review/): solo se marcan términos sensibles';
        }
        if ($marcas !== []) {
            $avisos[] = 'leer el texto con cuidado: ' . implode(', ', $marcas);
        }

        return new Perfil(
            static::RED,
            $url,
            $usuario,
            $nombre,
            $titular,
            self::textoLimpio($c['lugar'] ?? null),
            $descripcion,
            $capturado,
            $avisos,
            self::textoLimpio($c['nacimiento'] ?? null),
            self::textoLimpio($c['muerte'] ?? null),
            self::textoLimpio($c['lugar_nacimiento'] ?? null),
            self::textoLimpio($c['lugar_muerte'] ?? null),
            [],
            $marcas,
        );
    }

    /**
     * Lo que falta o hay que tener en cuenta de la página, antes de revisar su texto.
     *
     * @return list<string>
     */
    private function avisosDeLaPagina(?string $url, ?string $capturado, bool $publicacion, ?string $nombre, ?string $usuario): array
    {
        $avisos = $this->avisosDeLaRed($url);
        if ($nombre === null && !$publicacion) {
            $avisos[] = 'sin nombre: la página no trae las etiquetas que se leen; quizá pide iniciar sesión';
        }
        if ($url === null) {
            $avisos[] = 'sin dirección: no se puede citar la fuente';
        }
        if ($capturado === null) {
            $avisos[] = 'sin fecha de captura: anótala al citar la fuente';
        }
        if ($publicacion) {
            $avisos[] = 'la dirección es de una publicación, no de un perfil: su texto no se guarda (ni descripción, ni nombre, ni titular, ni lugar)';
        }
        // Solo si de verdad quedó sin usuario: /people/Ana/1000 es una ruta «reservada», pero su número es el usuario.
        if ($usuario === null && $this->rutaReservada($url)) {
            $avisos[] = 'la dirección parece una publicación u otra página, no un perfil: sin usuario';
        }
        return $avisos;
    }

    /**
     * Avisos propios de la red, según la dirección (p. ej. que no es la página de una persona). Por defecto, ninguno.
     *
     * @return list<string>
     */
    protected function avisosDeLaRed(?string $url): array
    {
        return [];
    }

    /** La descripción, cortada con «…» si pasa del largo máximo. */
    private static function recortar(?string $descripcion): ?string
    {
        if ($descripcion === null || mb_strlen($descripcion) <= self::LARGO_MAXIMO_DESCRIPCION) {
            return $descripcion;
        }
        return rtrim(mb_substr($descripcion, 0, self::LARGO_MAXIMO_DESCRIPCION - 1)) . '…';
    }

    /** El texto sin espacios ni basura de maquetación (ver {@see Metadatos::limpiar()}), o null si no queda nada. */
    private static function textoLimpio(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $valor = Metadatos::limpiar($valor);
        return $valor === '' ? null : $valor;
    }
}
