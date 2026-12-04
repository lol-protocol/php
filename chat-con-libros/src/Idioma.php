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

    /** El idioma de los textos cuando no se sabe cuál es el de la persona (el de la mayoría de los libros del repositorio). */
    public const PREDETERMINADO = 'es';

    /** Orden en que se prueban los idiomas al detectar; el primero gana los empates. */
    public const CODIGOS = ['es', 'en', 'fr', 'pt', 'it', 'de', 'ru', 'zh', 'ja'];

    /** Con cuántos términos se detecta el idioma de un texto, y qué parte de ellos tiene que ser palabras vacías. */
    private const TERMINOS_PARA_DETECTAR = 3000;
    private const MINIMO_VACIAS_POR_CIEN = 12;

    /** Desde cuántos idiomas se traduce una pregunta: los de alfabeto latino se parecen (es, pt, it empatan a menudo). */
    private const CANDIDATAS = 3;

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
        foreach (Lineas::utiles((string) file_get_contents($ruta)) as $linea) {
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
     * Qué se pregunta, para presentar la respuesta: «por-que», «quien», «donde» o «defecto» (otra cosa). Compara con las frases
     * de intencion.por-que.contiene, intencion.quien.contiene e intencion.donde.contiene del perfil.
     */
    public function tipoDePregunta(string $pregunta): string
    {
        $q = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $this->normalizar($pregunta)));
        $cjk = $this->escritura === 'cjk';
        $texto = $cjk ? str_replace(' ', '', $q) : " $q ";
        foreach (['por-que', 'quien', 'donde'] as $tipo) {
            foreach (self::lista($this->datos["intencion.$tipo.contiene"] ?? '') as $frase) {
                if (str_contains($texto, $cjk ? str_replace(' ', '', $frase) : " $frase ")) {
                    return $tipo;
                }
            }
        }
        return 'defecto';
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

    // ---- detección ----------------------------------------------------------------------------

    /**
     * El idioma en que está escrito un texto. Primero por la escritura (kana → japonés, ideogramas → chino, cirílico
     * → ruso) y, en alfabeto latino, por cuál de los idiomas tiene más palabras vacías entre las primeras palabras;
     * si ninguno llega al 12 %, es «und». Con $preferido (el idioma del libro, para detectar el de una pregunta), un
     * empate lo gana ese: «o que dizia a carta» es igual de español que de portugués.
     */
    public static function detectar(string $texto, ?self $preferido = null): self
    {
        $a = self::analizar($texto);
        if ($a['letras'] === 0) {
            return self::generico();
        }
        if ($a['kana'] * 20 >= $a['letras']) {
            return self::cargar('ja');
        }
        if ($a['han'] * 5 >= $a['letras']) {
            // Un texto de solo ideogramas es igual de chino que de japonés: gana el idioma preferido si es uno de los dos.
            return $preferido !== null && $preferido->escritura === 'cjk' ? $preferido : self::cargar('zh');
        }
        if ($a['cirilico'] * 5 >= $a['letras'] * 2) {
            return self::cargar('ru');
        }

        $puntajes = self::puntajesLatinos($a['muestra']);
        $mejor = null;
        $mejorAciertos = 0;
        foreach ($puntajes['aciertos'] as $codigo => $aciertos) {
            if ($aciertos > $mejorAciertos) {
                [$mejor, $mejorAciertos] = [self::cargar($codigo), $aciertos];
            }
        }
        if ($preferido !== null && $mejorAciertos > 0 && ($puntajes['aciertos'][$preferido->codigo] ?? -1) === $mejorAciertos) {
            $mejor = $preferido;
        }
        if ($mejor === null || $puntajes['terminos'] === 0 || $mejorAciertos * 100 < $puntajes['terminos'] * self::MINIMO_VACIAS_POR_CIEN) {
            return self::generico();
        }
        return $mejor;
    }

    /**
     * Los idiomas, distintos del del libro, en que podría estar escrita una pregunta, para traducirla con el diccionario
     * de equivalencias desde cada uno: no solo el más probable, porque una pregunta corta se confunde con un idioma
     * parecido (el portugués con el español) y, si solo tiene ideogramas, es igual de china que de japonesa. En
     * alfabeto latino, los que tienen al menos tantas palabras vacías como el del libro (y el 12 % del texto), los
     * tres mejores. Vacía si la pregunta parece estar en el idioma del libro.
     *
     * @return list<self>
     */
    public static function candidatas(string $texto, self $libro): array
    {
        $a = self::analizar($texto);
        if ($a['letras'] === 0) {
            return [];
        }
        if ($a['kana'] * 20 >= $a['letras']) {
            return $libro->codigo === 'ja' ? [] : [self::cargar('ja')];
        }
        if ($a['han'] * 5 >= $a['letras']) {
            return array_values(array_filter(
                [self::cargar('zh'), self::cargar('ja')],
                static fn (self $i): bool => $i->codigo !== $libro->codigo,
            ));
        }
        if ($a['cirilico'] * 5 >= $a['letras'] * 2) {
            return $libro->codigo === 'ru' ? [] : [self::cargar('ru')];
        }

        $puntajes = self::puntajesLatinos($a['muestra']);
        $delLibro = $puntajes['aciertos'][$libro->codigo] ?? 0;
        $candidatas = [];
        foreach ($puntajes['aciertos'] as $codigo => $aciertos) {
            if ($codigo !== $libro->codigo && $aciertos > 0 && $aciertos >= $delLibro
                && $aciertos * 100 >= $puntajes['terminos'] * self::MINIMO_VACIAS_POR_CIEN) {
                $candidatas[$codigo] = $aciertos;
            }
        }
        arsort($candidatas); // estable: a igual puntaje, el orden de CODIGOS
        return array_map([self::class, 'cargar'], array_slice(array_keys($candidatas), 0, self::CANDIDATAS));
    }

    /**
     * Cuántas letras de cada escritura tiene el principio de un texto.
     *
     * @return array{letras:int, kana:int, han:int, cirilico:int, muestra:string}
     */
    private static function analizar(string $texto): array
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
        return ['letras' => $letras, 'kana' => $kana, 'han' => $han, 'cirilico' => $cirilico, 'muestra' => $muestra];
    }

    /**
     * De cada idioma de alfabeto latino, cuántas de las primeras palabras del texto son palabras vacías suyas.
     *
     * @return array{aciertos:array<string,int>, terminos:int}
     */
    private static function puntajesLatinos(string $muestra): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', self::generico()->normalizar($muestra), $m);
        $terminos = array_slice($m[0], 0, self::TERMINOS_PARA_DETECTAR);
        $aciertos = [];
        foreach (self::todos() as $idioma) {
            if ($idioma->escritura !== 'latina') {
                continue;
            }
            $n = 0;
            foreach ($terminos as $t) {
                $n += isset($idioma->vacias[$t]) ? 1 : 0;
            }
            $aciertos[$idioma->codigo] = $n;
        }
        return ['aciertos' => $aciertos, 'terminos' => count($terminos)];
    }

    /** @return list<string> */
    private static function lista(string $valor): array
    {
        return $valor === '' ? [] : explode('|', $valor);
    }
}
