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

    /** Una corrida de letras, marcas y cifras. */
    public const PALABRA = '/[\p{L}\p{M}\p{N}]+/u';

    /** Orden en que se prueban los idiomas al detectar; el primero gana los empates. */
    public const CODIGOS = ['es', 'en', 'fr', 'pt', 'it', 'de', 'ru', 'zh', 'ja'];

    /** @var array<string,self> */
    private static array $cache = [];

    /** Cómo se lleva un texto de este idioma a palabras y términos. */
    private readonly PalabrasDeIdioma $palabras;

    /** @param array<string,string> $datos clave → valor del .tsv */
    private function __construct(
        public readonly string $codigo,
        public readonly string $nombre,
        public readonly string $escritura,
        private readonly array $datos,
    ) {
        $this->palabras = new PalabrasDeIdioma($datos, $this->esCjk());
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

    /** Si se escribe sin espacios (chino y japonés): se busca por caracteres y pares de caracteres, y todo «corto» mide menos. */
    public function esCjk(): bool
    {
        return $this->escritura === 'cjk';
    }

    /** Lo que separa dos palabras u oraciones: un espacio, o nada en chino y japonés. */
    public function espacio(): string
    {
        return $this->esCjk() ? '' : ' ';
    }

    /** Minúsculas y sin marcas (ver Plegado). */
    public function normalizar(string $texto): string
    {
        return Plegado::plegar($texto);
    }

    /**
     * Las palabras de un texto, ya normalizadas, en orden y sin las vacías. En chino y japonés,
     * cada carácter y cada par de caracteres seguidos (los términos de búsqueda).
     *
     * @return list<string>
     */
    public function palabras(string $texto): array
    {
        return array_column($this->formas($texto), 0);
    }

    /**
     * Lo mismo que palabras(), pero cada una con la forma en que está escrita en el texto (en
     * minúsculas, con sus acentos), para mostrarla: [«nao», «não»].
     *
     * @return list<array{string,string}> [palabra normalizada, forma escrita]
     */
    public function formas(string $texto): array
    {
        return $this->palabras->formas($texto);
    }

    /**
     * Los términos de búsqueda: las palabras con la raíz aplicada.
     *
     * @return list<string>
     */
    public function terminos(string $texto): array
    {
        return array_map($this->palabras->raiz(...), $this->palabras($texto));
    }

    /**
     * Raíz muy simple: quita el plural y, después, una terminación de la lista (ver el encabezado
     * de los perfiles) si queda una raíz de raiz-minima letras o más. No es un lematizador: junta
     * las formas comunes, no todas. En chino y japonés no hay raíz.
     */
    public function raiz(string $palabra): string
    {
        return $this->palabras->raiz($palabra);
    }

    // ---- preguntas y respuestas ---------------------------------------------------------------

    /** Qué se está preguntando si se contesta con reglas («saludo», «ayuda»…), o null (ver Intenciones). */
    public function intencion(string $pregunta, string $nombres = ''): ?string
    {
        return Intenciones::de($this, $pregunta, $nombres);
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
        return Lineas::opciones($this->datos[$clave] ?? '');
    }

    /**
     * Un mensaje del perfil con {titulo}, {autor}, {temas}… reemplazados.
     *
     * @param array<string,string> $datos
     */
    public function mensaje(string $clave, array $datos = []): string
    {
        // strtr reemplaza todo de una vez: un título que diga «{autor}» se queda como está.
        $marcas = array_map(static fn (string $nombre): string => '{' . $nombre . '}', array_keys($datos));
        return strtr($this->datos["mensaje.$clave"] ?? '', array_combine($marcas, $datos));
    }

    /** Un título entre las comillas de este idioma («…», “…”, 《…》). */
    public function citar(string $texto): string
    {
        return $this->mensaje('comillas', ['texto' => $texto]);
    }

    /** Lo que dice el libro, entre comillas: en chino y japonés no son las de los títulos (“…” y 「…」, no 《…》 ni 『…』). */
    public function citarPasaje(string $texto): string
    {
        return $this->mensaje(isset($this->datos['mensaje.comillas-de-cita']) ? 'comillas-de-cita' : 'comillas', ['texto' => $texto]);
    }

    /** Lo que separa los elementos de una lista en este idioma: «, » (sin espacio en chino y japonés). */
    public function coma(): string
    {
        return $this->mensaje('separador') . $this->espacio();
    }

    /**
     * «A», «A y B», «A, B y C», con la coma y la «y» de este idioma.
     *
     * @param list<string> $elementos
     */
    public function enumerar(array $elementos): string
    {
        $ultimo = array_pop($elementos);
        if ($elementos === []) {
            return $ultimo ?? '';
        }
        $espacio = $this->espacio();
        return implode($this->coma(), $elementos) . $espacio . $this->mensaje('y') . $espacio . $ultimo;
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
        return Lineas::opciones($this->datos["etiqueta.$nombre"] ?? '');
    }

    public function capituloRegex(): ?string
    {
        $r = $this->datos['capitulo-regex'] ?? '';
        return $r === '' ? null : $r;
    }

    public function esVacia(string $palabra): bool
    {
        return $this->palabras->esVacia($palabra);
    }
}
