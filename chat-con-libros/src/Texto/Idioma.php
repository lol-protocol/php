<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

use ChatLibros\Rutas;

/**
 * Un idioma: lo que sabe el chat de él, leído de datos/estaticos/idiomas/<código>.tsv (ver el encabezado
 * de cada archivo). Con él se normaliza y se divide en palabras un texto, se saca la raíz de las
 * palabras, se reconocen las preguntas por el saludo, la ayuda, el autor, el título o el resumen
 * y se responde en ese idioma. Un idioma sin perfil se trata con «und» (sin palabras vacías ni
 * raíz, pero con las letras Unicode bien). La versión en Java (Idioma.java) hace exactamente lo
 * mismo con los mismos archivos; pruebas/datos/vectores-idiomas.tsv comprueba que den lo mismo.
 *
 * Latino y cirílico: se parte en palabras de letras y cifras. Chino y japonés (escritura «cjk»):
 * no hay espacios, así que cada carácter y cada par de caracteres seguidos es un término, y los
 * caracteres de «vacias» (y, en japonés, todo el hiragana) cortan el texto.
 */
final class Idioma
{
    public const GENERICO = 'und';

    /** El idioma de los textos cuando no se sabe cuál es el de la persona (el de la mayoría de los libros del repositorio). */
    public const PREDETERMINADO = 'es';

    /** Orden en que se prueban los idiomas al detectar; el primero gana los empates. */
    public const CODIGOS = ['es', 'en', 'fr', 'pt', 'it', 'de', 'ru', 'zh', 'ja'];

    /** @var array<string,self> */
    private static array $cache = [];

    /** @var array<string,true> */
    private array $vacias = [];

    /** @var list<array{string,int}> terminación del plural y desde cuántas letras se quita */
    private array $plural = [];

    /** @var list<array{string,string}> terminación y por qué se cambia */
    private array $sufijos = [];

    /** @param array<string,string> $datos clave → valor del .tsv */
    private function __construct(
        public readonly string $codigo,
        public readonly string $nombre,
        public readonly string $escritura,
        private readonly int $raizMinima,
        private readonly bool $cortarHiragana,
        private readonly bool $dobleConsonante,
        private readonly array $datos,
    ) {
        foreach (self::lista($datos['vacias'] ?? '') as $v) {
            $this->vacias[$v] = true;
        }
        foreach (self::lista($datos['plural'] ?? '') as $par) {
            [$sufijo, $desde] = explode(':', $par, 2);
            $this->plural[] = [$sufijo, (int) $desde];
        }
        foreach (self::lista($datos['sufijos'] ?? '') as $s) {
            $this->sufijos[] = str_contains($s, '>') ? explode('>', $s, 2) : [$s, ''];
        }
        // De la terminación más larga a la más corta (estable: a igual largo, el orden del archivo).
        usort($this->sufijos, static fn (array $a, array $b): int => mb_strlen($b[0]) <=> mb_strlen($a[0]));
    }

    /** El perfil de un código («es», «zh»…); null si no hay uno. */
    public static function porCodigo(string $codigo): ?self
    {
        if (isset(self::$cache[$codigo])) {
            return self::$cache[$codigo];
        }
        if (!preg_match('/^[a-z]{2,3}$/', $codigo)) {
            return null;
        }
        $ruta = Rutas::datoEstatico("idiomas/$codigo.tsv");
        if (!is_file($ruta)) {
            return null;
        }
        $datos = [];
        foreach (Lineas::filasDelArchivo($ruta, 2) as $partes) {
            $datos[$partes[0]] = $partes[1] ?? '';
        }
        return self::$cache[$codigo] = new self(
            $datos['codigo'] ?? $codigo,
            $datos['nombre'] ?? $codigo,
            $datos['escritura'] ?? 'latina',
            (int) ($datos['raiz-minima'] ?? 3),
            ($datos['cortar-hiragana'] ?? '') === 'si',
            ($datos['doble-consonante'] ?? '') === 'si',
            $datos,
        );
    }

    /** El perfil de Idioma::PREDETERMINADO. */
    public static function predeterminado(): self
    {
        return self::cargar(self::PREDETERMINADO);
    }

    /** Lo mismo, pero con «und» cuando no hay perfil. */
    public static function cargar(string $codigo): self
    {
        return self::porCodigo($codigo) ?? self::generico();
    }

    public static function generico(): self
    {
        return self::porCodigo(self::GENERICO) ?? throw new \RuntimeException('Falta datos/estaticos/idiomas/und.tsv');
    }

    /** @return list<self> los idiomas con perfil, en el orden de CODIGOS */
    public static function todos(): array
    {
        $idiomas = [];
        foreach (self::CODIGOS as $codigo) {
            $idioma = self::porCodigo($codigo);
            if ($idioma !== null) {
                $idiomas[] = $idioma;
            }
        }
        return $idiomas;
    }

    // ---- texto ------------------------------------------------------------------------------

    /** Minúsculas y sin marcas (ver Plegado). */
    public function normalizar(string $s): string
    {
        return Plegado::plegar($s);
    }

    /**
     * Las palabras de un texto, ya normalizadas, en orden y sin las vacías. En chino y japonés,
     * cada carácter y cada par de caracteres seguidos (los términos de búsqueda).
     *
     * @return list<string>
     */
    public function palabras(string $s): array
    {
        return array_column($this->formas($s), 0);
    }

    /**
     * Lo mismo que palabras(), pero cada una con la forma en que está escrita en el texto (en
     * minúsculas, con sus acentos), para mostrarla: [«nao», «não»].
     *
     * @return list<array{string,string}> [palabra normalizada, forma escrita]
     */
    public function formas(string $s): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', mb_strtolower($s, 'UTF-8'), $m);
        $formas = [];
        foreach ($m[0] as $escrita) {
            $corrida = $this->normalizar($escrita);
            if ($this->escritura === 'cjk') {
                foreach (Cjk::partirPorEscritura($corrida) as [$esCjk, $trozo]) {
                    if ($esCjk) {
                        foreach (Cjk::terminos($trozo, fn (string $c): bool => $this->corta($c)) as $t) {
                            $formas[] = [$t, $t];
                        }
                    } elseif (mb_strlen($trozo) >= 2 && !isset($this->vacias[$trozo])) {
                        $formas[] = [$trozo, $trozo];
                    }
                }
            } elseif (mb_strlen($corrida) >= 2 && !isset($this->vacias[$corrida])) {
                $formas[] = [$corrida, $escrita];
            }
        }
        return $formas;
    }

    /**
     * Los términos de búsqueda: las palabras con la raíz aplicada.
     *
     * @return list<string>
     */
    public function terminos(string $s): array
    {
        return array_map([$this, 'raiz'], $this->palabras($s));
    }

    /**
     * Raíz muy simple: quita el plural y, después, una terminación de la lista (ver el encabezado
     * de los perfiles) si queda una raíz de raiz-minima letras o más. No es un lematizador: junta
     * las formas comunes, no todas. En chino y japonés no hay raíz.
     */
    public function raiz(string $palabra): string
    {
        if ($this->escritura === 'cjk') {
            return $palabra;
        }
        $p = $palabra;
        foreach ($this->plural as [$sufijo, $desde]) {
            if (mb_strlen($p) > $desde && str_ends_with($p, $sufijo)) {
                $p = substr($p, 0, -strlen($sufijo));
                break;
            }
        }
        foreach ($this->sufijos as [$sufijo, $por]) {
            if (str_ends_with($p, $sufijo) && mb_strlen($p) - mb_strlen($sufijo) >= $this->raizMinima) {
                $raiz = substr($p, 0, -strlen($sufijo)) . $por;
                return $this->dobleConsonante ? self::sinConsonanteDoble($raiz) : $raiz;
            }
        }
        return $p;
    }

    /** «stopp» → «stop», pero «ball» y «pass» se quedan como están (ll, ss y zz son normales). */
    private static function sinConsonanteDoble(string $raiz): string
    {
        $n = strlen($raiz);
        if ($n >= 2 && $raiz[$n - 1] === $raiz[$n - 2] && preg_match('/^[b-df-hj-km-np-tv-z]$/', $raiz[$n - 1]) === 1
            && !in_array($raiz[$n - 1], ['l', 's', 'z'], true)) {
            return substr($raiz, 0, -1);
        }
        return $raiz;
    }

    // ---- preguntas y respuestas ---------------------------------------------------------------

    /** Qué se está preguntando si se contesta con reglas («saludo», «ayuda»…), o null (ver Intenciones). */
    public function intencion(string $pregunta): ?string
    {
        return Intenciones::de($this, $pregunta);
    }

    /** «por-que», «quien», «donde» o «defecto» (ver Intenciones). */
    public function tipoDePregunta(string $pregunta): string
    {
        return Intenciones::tipo($this, $pregunta);
    }

    /**
     * Las frases de una clave del perfil («intencion.saludo.inicio»…), ya normalizadas.
     *
     * @return list<string>
     */
    public function frases(string $clave): array
    {
        return self::lista($this->datos[$clave] ?? '');
    }

    /**
     * Un mensaje del perfil con {titulo}, {autor}, {temas}… reemplazados.
     *
     * @param array<string,string> $datos
     */
    public function mensaje(string $clave, array $datos = []): string
    {
        $texto = $this->datos["mensaje.$clave"] ?? '';
        foreach ($datos as $nombre => $valor) {
            $texto = str_replace('{' . $nombre . '}', $valor, $texto);
        }
        return $texto;
    }

    /** Un texto entre las comillas de este idioma («…», “…”, 「…」). */
    public function citar(string $texto): string
    {
        return $this->mensaje('comillas', ['texto' => $texto]);
    }

    /** Lo que separa los elementos de una lista en este idioma: «, » (sin espacio en chino y japonés). */
    public function coma(): string
    {
        return $this->mensaje('separador') . ($this->escritura === 'cjk' ? '' : ' ');
    }

    /**
     * Los textos de la página web de este idioma (las claves «mensaje.web.*», sin el prefijo), con {…} sin reemplazar.
     *
     * @return array<string,string>
     */
    public function textosWeb(): array
    {
        $textos = [];
        foreach ($this->datos as $clave => $valor) {
            if (str_starts_with($clave, 'mensaje.web.')) {
                $textos[substr($clave, strlen('mensaje.web.'))] = $valor;
            }
        }
        return $textos;
    }

    /**
     * Las etiquetas de «Título:», «Autor:», «Idioma:» y «Capítulo» de este idioma.
     *
     * @return list<string>
     */
    public function etiquetas(string $nombre): array
    {
        return self::lista($this->datos["etiqueta.$nombre"] ?? '');
    }

    public function capituloRegex(): ?string
    {
        $r = $this->datos['capitulo-regex'] ?? '';
        return $r === '' ? null : $r;
    }

    public function esVacia(string $palabra): bool
    {
        return isset($this->vacias[$palabra]);
    }

    /** Si el carácter (de chino o japonés) corta el texto en vez de ser un término: las vacías y, en japonés, el hiragana. */
    private function corta(string $caracter): bool
    {
        return isset($this->vacias[$caracter]) || ($this->cortarHiragana && Cjk::esHiragana(mb_ord($caracter)));
    }

    /** @return list<string> */
    private static function lista(string $valor): array
    {
        return $valor === '' ? [] : explode('|', $valor);
    }
}
