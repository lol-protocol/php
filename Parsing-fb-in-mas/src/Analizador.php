<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/**
 * Base de los analizadores. Recibe el HTML de una página que la persona ya guardó:
 * ningún analizador descarga nada, inicia sesión ni sigue enlaces.
 */
abstract class Analizador
{
    private const LARGO_MAXIMO_DESCRIPCION = 500;

    /** Nombre corto de la red: `facebook`, `linkedin`, `twitter`… */
    abstract public function red(): string;

    /**
     * Dominios de la red (sin `www.`): `twitter.com`, `x.com`…
     *
     * @return list<string>
     */
    abstract public function dominios(): array;

    /**
     * Completa los campos propios de la red a partir de lo que leyó {@see Metadatos}.
     *
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
     * @param ?string $url dirección de la página, si se conoce
     * @return array{usuario?: ?string, nombre?: ?string, titular?: ?string, lugar?: ?string, descripcion?: ?string, nacimiento?: ?string, muerte?: ?string, lugar_nacimiento?: ?string, lugar_muerte?: ?string}
     */
    abstract protected function extraer(array $d, ?string $url): array;

    /**
     * Primeros segmentos de la ruta que no son el nombre de un usuario (`p`, `home`, `people`…),
     * en minúsculas. Por defecto, ninguno.
     *
     * @return list<string>
     */
    protected function reservados(): array
    {
        return [];
    }

    /**
     * Expresiones (sin delimitadores) que, contra la RUTA de la dirección, dicen que la página es una publicación
     * (un tuit, un video, un `/p/…`) y no un perfil. Por defecto, ninguna.
     *
     * @return list<string>
     */
    protected function patronesDePublicacion(): array
    {
        return [];
    }

    /**
     * Dominios donde TODA página es una publicación (el acortador `youtu.be`). Por defecto, ninguno.
     *
     * @return list<string>
     */
    protected function dominiosDePublicacion(): array
    {
        return [];
    }

    /** Si la dirección es de una publicación: su texto no es la biografía de nadie, así que no se guarda. */
    private function esPublicacion(?string $url): bool
    {
        $ruta = self::rutaDe($url);
        if ($ruta === null) {
            return false;
        }
        if (in_array(self::host($url), $this->dominiosDePublicacion(), true) && trim($ruta, '/') !== '') {
            return true;
        }
        foreach ($this->patronesDePublicacion() as $patron) {
            if (preg_match('~' . $patron . '~i', $ruta) === 1) {
                return true;
            }
        }
        return false;
    }

    /** El usuario que dice la ruta de la dirección, o null si ese segmento está reservado. */
    protected function usuarioDeRuta(?string $url): ?string
    {
        return $this->rutaReservada($url) ? null : self::primerSegmento($url);
    }

    /** Si la ruta empieza por un segmento reservado ({@see reservados()}): no es la página de un usuario. */
    private function rutaReservada(?string $url): bool
    {
        $segmento = self::primerSegmento($url);
        return $segmento !== null && in_array(strtolower($segmento), $this->reservados(), true);
    }

    /**
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
     */
    public function reconoce(array $d): bool
    {
        $host = self::host(self::urlDe($d));
        if ($host === null) {
            return false;
        }
        foreach ($this->dominios() as $dominio) {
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
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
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

        $avisos = $this->avisosDeLaPagina($url, $capturado, $publicacion, $nombre);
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
            $this->red(),
            $url,
            self::textoLimpio($c['usuario'] ?? null),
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
    private function avisosDeLaPagina(?string $url, ?string $capturado, bool $publicacion, ?string $nombre): array
    {
        $avisos = [];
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
        if ($this->rutaReservada($url)) {
            $avisos[] = 'la dirección parece una publicación u otra página, no un perfil: sin usuario';
        }
        return $avisos;
    }

    /** La descripción, cortada con «…» si pasa del largo máximo. */
    private static function recortar(?string $descripcion): ?string
    {
        if ($descripcion === null || mb_strlen($descripcion) <= self::LARGO_MAXIMO_DESCRIPCION) {
            return $descripcion;
        }
        return rtrim(mb_substr($descripcion, 0, self::LARGO_MAXIMO_DESCRIPCION - 1)) . '…';
    }

    /**
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
     */
    public static function urlDe(array $d): ?string
    {
        foreach ([$d['canonica'], $d['meta']['og:url'] ?? null, $d['persona']['url'] ?? null] as $url) {
            if ($url !== null && preg_match('#^https?://#i', $url) === 1) {
                return $url;
            }
        }
        return null;
    }

    public static function host(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return null;
        }
        $host = strtolower($host);
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * Separa «Ana Ejemplo (@anaejemplo) / X» en nombre y usuario. Con `$arroba` en falso busca
     * «Ana Ejemplo (anaejemplo)», como Pinterest.
     *
     * @param string $usuario expresión del usuario, sin delimitadores
     * @return array{0: ?string, 1: ?string} nombre y usuario, o dos null si el título no tiene esa forma
     */
    protected static function nombreYUsuario(?string $titulo, string $usuario = '[\w.]{1,30}', bool $arroba = true): array
    {
        $patron = '/^(.*?)\s*\(' . ($arroba ? '@' : '') . '(' . $usuario . ')\)/u';
        if ($titulo !== null && preg_match($patron, $titulo, $m) === 1) {
            return [$m[1] !== '' ? $m[1] : null, $m[2]];
        }
        return [null, null];
    }

    /**
     * El título de la página: el de `og:title` o, si no lo trae, el de la etiqueta `<title>`.
     *
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
     */
    protected static function titulo(array $d): ?string
    {
        return $d['meta']['og:title'] ?? ($d['titulo'] ?? null);
    }

    /**
     * La descripción de `og:description`, o null.
     *
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
     */
    protected static function descripcion(array $d): ?string
    {
        return $d['meta']['og:description'] ?? null;
    }

    /**
     * Lo que comparten las redes cuyo título dice «Ana Ejemplo (@ana) …»: nombre y usuario del título, el usuario de la
     * dirección si el título no lo trae, y la descripción tal cual.
     *
     * @param ?string $usuarioDeLaRuta el usuario que dice la dirección, para cuando el título no lo dice
     * @return array{usuario: ?string, nombre: ?string, descripcion: ?string}
     */
    protected static function perfilDeTitulo(?string $titulo, ?string $descripcion, ?string $usuarioDeLaRuta, string $patronUsuario = '[\w.]{1,30}', bool $arroba = true): array
    {
        [$nombre, $usuario] = self::nombreYUsuario($titulo, $patronUsuario, $arroba);
        return ['usuario' => $usuario ?? $usuarioDeLaRuta, 'nombre' => $nombre, 'descripcion' => $descripcion];
    }

    /** El usuario de una ruta que lo lleva con arroba (`/@ana`), o null si la ruta no empieza por «@». */
    protected static function usuarioConArroba(?string $url): ?string
    {
        $segmento = self::primerSegmento($url);
        return $segmento !== null && str_starts_with($segmento, '@') && strlen($segmento) > 1 ? substr($segmento, 1) : null;
    }

    /**
     * Lo que comparten las páginas de personas fallecidas (Find a Grave, BillionGraves, WikiTree): los campos de
     * schema.org; el nombre del título si schema.org no lo trae; y como «usuario», el identificador que lleva la dirección.
     *
     * @param array{meta: array<string, string>, canonica: ?string, titulo: ?string, persona: ?array<string, string>} $d
     * @param string $patronId expresión de la dirección, con delimitadores y un solo grupo: el identificador
     * @param string $colaDelTitulo expresión (sin delimitadores) de lo que el título agrega tras el nombre
     * @return array{usuario: ?string, nombre: ?string, titular: ?string, lugar: ?string, descripcion: ?string, nacimiento: ?string, muerte: ?string, lugar_nacimiento: ?string, lugar_muerte: ?string}
     */
    protected static function personaConIdDeRuta(array $d, ?string $url, string $patronId, string $colaDelTitulo): array
    {
        $campos = self::camposDePersona($d['persona']);
        if ($campos['nombre'] === null && isset($d['meta']['og:title'])) {
            $campos['nombre'] = trim((string) preg_replace('/\s*(' . $colaDelTitulo . ')$/u', '', $d['meta']['og:title']));
        }
        $id = $url !== null && preg_match($patronId, $url, $m) === 1 ? rawurldecode($m[1]) : null;
        return ['usuario' => $id] + $campos;
    }

    /**
     * Los campos de una persona de schema.org (JSON-LD o microdatos) tal como los pide `extraer()`.
     * Agregar un campo a `Metadatos` pide cambiarlo aquí y en ningún otro sitio.
     *
     * @param ?array<string, string> $p
     * @return array{nombre: ?string, titular: ?string, lugar: ?string, descripcion: ?string, nacimiento: ?string, muerte: ?string, lugar_nacimiento: ?string, lugar_muerte: ?string}
     */
    protected static function camposDePersona(?array $p): array
    {
        return [
            'nombre' => $p['nombre'] ?? null,
            'titular' => $p['titular'] ?? null,
            'lugar' => $p['lugar'] ?? null,
            'descripcion' => $p['descripcion'] ?? null,
            'nacimiento' => $p['nacimiento'] ?? null,
            'muerte' => $p['muerte'] ?? null,
            'lugar_nacimiento' => $p['lugar_nacimiento'] ?? null,
            'lugar_muerte' => $p['lugar_muerte'] ?? null,
        ];
    }

    /** La parte de ruta de una dirección, o null si no hay dirección o no tiene ruta. */
    private static function rutaDe(?string $url): ?string
    {
        $ruta = $url === null ? null : parse_url($url, PHP_URL_PATH);
        return is_string($ruta) ? $ruta : null;
    }

    /** Primer segmento de la ruta de una dirección: `/ana.ejemplo/about` da `ana.ejemplo`. */
    protected static function primerSegmento(?string $url): ?string
    {
        $ruta = self::rutaDe($url);
        if ($ruta === null) {
            return null;
        }
        $segmento = explode('/', trim($ruta, '/'))[0];
        return $segmento === '' ? null : rawurldecode($segmento);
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
