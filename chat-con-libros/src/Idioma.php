<?php
declare(strict_types=1);

namespace ChatLibros;

/**
 * Un idioma: lo que sabe el chat de él, leído de datos/idiomas/<código>.tsv (ver el encabezado
 * de cada archivo). Con él se normaliza y se divide en palabras un texto, se saca la raíz de las
 * palabras, se reconocen las preguntas por el saludo, la ayuda, el autor, el título o el resumen
 * y se responde en ese idioma. Un idioma sin perfil se trata con «und» (sin palabras vacías ni
 * raíz, pero con las letras Unicode bien). La versión en Java (Idioma.java) hace exactamente lo
 * mismo con los mismos archivos; pruebas/vectores-idiomas.tsv comprueba que den lo mismo.
 *
 * Latino y cirílico: se parte en palabras de letras y cifras. Chino y japonés (escritura «cjk»):
 * no hay espacios, así que cada carácter y cada par de caracteres seguidos es un término, y los
 * caracteres de «vacias» (y, en japonés, todo el hiragana) cortan el texto.
 */
final class Idioma
{
    public const GENERICO = 'und';

    /** Orden en que se prueban los idiomas al detectar; el primero gana los empates. */
    public const CODIGOS = ['es', 'en', 'fr', 'pt', 'it', 'de', 'ru', 'zh', 'ja'];

    /** Con cuántos términos se detecta el idioma de un texto, y qué parte de ellos tiene que ser palabras vacías. */
    private const TERMINOS_PARA_DETECTAR = 3000;
    private const MINIMO_VACIAS_POR_CIEN = 12;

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
        $ruta = dirname(__DIR__) . "/datos/idiomas/$codigo.tsv";
        if (!is_file($ruta)) {
            return null;
        }
        $datos = [];
        foreach (file($ruta, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
            if ($linea === '' || $linea[0] === '#') {
                continue;
            }
            $partes = explode("\t", $linea, 2);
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

    /** Lo mismo, pero con «und» cuando no hay perfil. */
    public static function cargar(string $codigo): self
    {
        return self::porCodigo($codigo) ?? self::generico();
    }

    public static function generico(): self
    {
        return self::porCodigo(self::GENERICO) ?? throw new \RuntimeException('Falta datos/idiomas/und.tsv');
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
                foreach (self::partirPorEscritura($corrida) as [$esCjk, $trozo]) {
                    if ($esCjk) {
                        foreach ($this->terminosCjk($trozo) as $t) {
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

    // ---- chino y japonés ----------------------------------------------------------------------

    /** Si el carácter es del tipo que se indexa por caracteres: ideogramas Han, hiragana y katakana. */
    public static function esCjk(int $cp): bool
    {
        return ($cp >= 0x3400 && $cp <= 0x4DBF) || ($cp >= 0x4E00 && $cp <= 0x9FFF) || ($cp >= 0xF900 && $cp <= 0xFAFF)
            || ($cp >= 0x20000 && $cp <= 0x2FA1F) || ($cp >= 0x3040 && $cp <= 0x30FF) || ($cp >= 0x31F0 && $cp <= 0x31FF);
    }

    public static function esHiragana(int $cp): bool
    {
        return $cp >= 0x3040 && $cp <= 0x309F;
    }

    /**
     * Parte una corrida de letras en trozos que son todos CJK o todos de otra escritura.
     *
     * @return list<array{bool,string}>
     */
    private static function partirPorEscritura(string $corrida): array
    {
        $trozos = [];
        $actual = '';
        $tipo = null;
        foreach (mb_str_split($corrida) as $c) {
            $esCjk = self::esCjk(mb_ord($c));
            if ($tipo !== null && $esCjk !== $tipo) {
                $trozos[] = [$tipo, $actual];
                $actual = '';
            }
            $tipo = $esCjk;
            $actual .= $c;
        }
        if ($tipo !== null) {
            $trozos[] = [$tipo, $actual];
        }
        return $trozos;
    }

    /**
     * Los caracteres de vacias (y el hiragana, en japonés) cortan el texto; de cada trozo que
     * queda, por cada carácter: el carácter y, si hay otro detrás en el mismo trozo, el par.
     *
     * @return list<string>
     */
    private function terminosCjk(string $trozo): array
    {
        $terminos = [];
        $segmento = [];
        $cerrar = function () use (&$segmento, &$terminos): void {
            $n = count($segmento);
            for ($i = 0; $i < $n; $i++) {
                $terminos[] = $segmento[$i];
                if ($i + 1 < $n) {
                    $terminos[] = $segmento[$i] . $segmento[$i + 1];
                }
            }
            $segmento = [];
        };
        foreach (mb_str_split($trozo) as $c) {
            if (isset($this->vacias[$c]) || ($this->cortarHiragana && self::esHiragana(mb_ord($c)))) {
                $cerrar();
            } else {
                $segmento[] = $c;
            }
        }
        $cerrar();
        return $terminos;
    }

    // ---- preguntas y respuestas ---------------------------------------------------------------

    /**
     * Qué se está preguntando, si es de las preguntas que se contestan con reglas: «saludo»,
     * «ayuda», «autor», «titulo» o «resumen»; null si hay que buscar en el libro.
     */
    public function intencion(string $pregunta): ?string
    {
        $q = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $this->normalizar($pregunta)));
        if ($q === '') {
            return null;
        }
        $cjk = $this->escritura === 'cjk';
        $texto = $cjk ? str_replace(' ', '', $q) : " $q ";
        $coincide = function (string $clave, bool $alInicio) use ($texto, $cjk): bool {
            foreach (self::lista($this->datos[$clave] ?? '') as $frase) {
                $f = $cjk ? str_replace(' ', '', $frase) : " $frase ";
                if ($alInicio ? str_starts_with($texto, $f) : str_contains($texto, $f)) {
                    return true;
                }
            }
            return false;
        };
        return match (true) {
            $coincide('intencion.saludo.inicio', true) => 'saludo',
            $coincide('intencion.ayuda.contiene', false) => 'ayuda',
            $coincide('intencion.autor.contiene', false) => 'autor',
            $coincide('intencion.titulo.contiene', false) => 'titulo',
            $coincide('intencion.resumen.inicio', true), $coincide('intencion.resumen.contiene', false) => 'resumen',
            default => null,
        };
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

    // ---- detección ----------------------------------------------------------------------------

    /**
     * El idioma en que está escrito un texto. Primero por la escritura (kana → japonés, ideogramas
     * → chino, cirílico → ruso) y, en alfabeto latino, por cuál de los idiomas tiene más palabras
     * vacías entre las primeras palabras; si ninguno llega al 12 %, es «und».
     */
    public static function detectar(string $texto): self
    {
        $muestra = mb_substr($texto, 0, 30000);
        $letras = $kana = $han = $cirilico = 0;
        foreach (mb_str_split($muestra) as $c) {
            if (preg_match('/^\p{L}$/u', $c) !== 1) {
                continue;
            }
            $letras++;
            $cp = mb_ord($c);
            if ($cp >= 0x3040 && $cp <= 0x30FF) {
                $kana++;
            } elseif (self::esCjk($cp)) {
                $han++;
            } elseif ($cp >= 0x0400 && $cp <= 0x052F) {
                $cirilico++;
            }
        }
        if ($letras === 0) {
            return self::generico();
        }
        if ($kana * 20 >= $letras) {
            return self::cargar('ja');
        }
        if ($han * 5 >= $letras) {
            return self::cargar('zh');
        }
        if ($cirilico * 5 >= $letras * 2) {
            return self::cargar('ru');
        }

        $base = self::generico();
        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', $base->normalizar($muestra), $m);
        $terminos = array_slice($m[0], 0, self::TERMINOS_PARA_DETECTAR);
        $mejor = null;
        $mejorAciertos = 0;
        foreach (self::todos() as $idioma) {
            if ($idioma->escritura !== 'latina') {
                continue;
            }
            $aciertos = 0;
            foreach ($terminos as $t) {
                $aciertos += isset($idioma->vacias[$t]) ? 1 : 0;
            }
            if ($aciertos > $mejorAciertos) {
                [$mejor, $mejorAciertos] = [$idioma, $aciertos];
            }
        }
        if ($mejor === null || $terminos === [] || $mejorAciertos * 100 < count($terminos) * self::MINIMO_VACIAS_POR_CIEN) {
            return self::generico();
        }
        return $mejor;
    }

    /** @return list<string> */
    private static function lista(string $valor): array
    {
        return $valor === '' ? [] : explode('|', $valor);
    }
}
