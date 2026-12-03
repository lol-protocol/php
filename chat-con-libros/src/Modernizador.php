<?php
declare(strict_types=1);

namespace ChatLibros;

/**
 * Pone en español de hoy un texto en español antiguo, solo con reglas y tablas: es opcional y va por libro
 * (<libro>.modernizar.json junto al .txt; para una colección, modernizar.json dentro de su carpeta). Un libro sin
 * tabla no se modifica.
 *
 * Qué hace: cambia ortografía y palabras antiguas con las tablas («vuestra merced» → «usted», «mesmo» → «mismo»,
 * «decille» → «decirle»), pasa los pronombres pegados al verbo a su lugar («díjole» → «le dijo») y convierte el diálogo
 * con raya en «Sancho respondió: «…»». Lo único que puede agregar al texto del libro es lo que sale de la tabla, de
 * una forma «pronombre + verbo» o del verbo que dice quién habla; Parafrasea descarta la paráfrasis si sale otra
 * cosa. Es solo para español: en otro idioma no hace nada. Solo PHP.
 *
 * Formato de la tabla (ver pruebas/modernizar-ejemplo.json): «frases» (se aplican antes), «palabras», «infinitivos»
 * («decille» → «decirle») y «sinonimos» (palabras que ya no se usan por otras de hoy con la misma concordancia).
 */
final class Modernizador
{
    private const VERBOS_DECIR = '(?:dijo|respondió|replicó|preguntó|añadió|contestó|prosiguió|decía|respondía|replicaba|preguntaba|volvió a decir)(?: (?:a esto|entonces|luego|a esta sazón))?';

    /** Pretéritos irregulares que solo llevan acento escrito por el pronombre pegado («díjole»). */
    private const IRREGULARES = ['dijo', 'hizo', 'puso', 'tuvo', 'trajo', 'quiso', 'vino', 'pudo', 'supo', 'anduvo', 'estuvo', 'avino', 'sucedió',
        'dijeron', 'hicieron', 'pusieron', 'tuvieron', 'trajeron', 'quisieron', 'vinieron', 'pudieron', 'supieron'];

    /** Imperativos de verbos en -iar que se siguen escribiendo con pronombre pegado («envíanos», «desvíate»). */
    private const IMPERATIVOS_EN_IAR = ['envía', 'desvía', 'confía', 'guía', 'fía', 'cría', 'espía', 'varía', 'lía'];

    /** Formas que terminan como un verbo con pronombre pegado pero no lo son (un nombre propio). */
    private const NO_ENCLITICOS = ['euríalo'];

    /** @var array<string,string> */
    private array $frases;

    /** @var array<string,string> */
    private array $palabras;

    /** @var array<string,true> palabras que pueden salir sin estar en el pasaje: las de las tablas y las de «le dijo» */
    private array $permitidas = [];

    public function __construct(string $rutaTablas)
    {
        $t = json_decode((string) file_get_contents($rutaTablas), true, 512, JSON_THROW_ON_ERROR);
        $this->frases = $t['frases'] ?? [];
        $this->palabras = ($t['palabras'] ?? []) + ($t['infinitivos'] ?? []) + ($t['sinonimos'] ?? []);
        foreach ([$this->frases, $this->palabras] as $tabla) {
            foreach ($tabla as $nueva) {
                $this->permitir($nueva);
            }
        }
    }

    /** La tabla de un libro o de una colección si existe junto a él; null si no. */
    public static function paraRuta(string $ruta): ?self
    {
        $tabla = is_dir($ruta)
            ? rtrim($ruta, '/') . '/modernizar.json'
            : (string) preg_replace('/\.(txt|epub)$/i', '', $ruta) . '.modernizar.json';
        return is_file($tabla) ? new self($tabla) : null;
    }

    /** Las palabras que la modernización puede haber agregado (para la garantía de Parafrasea). */
    public function permitidas(): array
    {
        return $this->permitidas;
    }

    /**
     * «— Yo no lo sé —respondió Sancho— que lo veremos.» → «Sancho respondió: «Yo no lo sé, que lo
     * veremos.»». Si la raya no cierra con quien habla, lo que sigue es narración y queda fuera de las comillas.
     */
    public function dialogo(string $texto): string
    {
        $raya = '[-—–]';
        $quien = '(?:(?:don|doña|el|la) )?(?:[\p{Lu}][\p{L}]+|(?<=el |la )[\p{L}]{4,})'
            . '(?: (?:de la|del|de) [\p{Lu}][\p{L}]+)?(?: [\p{Lu}][\p{L}]+)?(?!\p{L})';
        $re = '/^' . $raya . '\s*(?<habla>.+?)\s*' . $raya . '\s*(?<verbo>' . self::VERBOS_DECIR . ')\s+'
            . '(?<quien>' . $quien . ')\s*(?<cierre>' . $raya . ')?\s*(?<sep>[.,;:]?)\s*(?<resto>.*)$/u';
        if (!preg_match($re, trim($texto), $m)) {
            return $texto;
        }
        $habla = (string) preg_replace('/^[«\s]+|[»,\s]+$/u', '', $m['habla']);
        $resto = trim($m['resto']);
        // Con raya de cierre o con coma, lo que sigue es la misma persona hablando.
        if ($resto !== '' && ($m['cierre'] !== '' || $m['sep'] === ',')) {
            $habla .= ($m['sep'] === '.' ? '. ' : ', ') . $resto;
            $resto = '';
        }
        $salida = self::mayuscula($m['quien']) . " {$m['verbo']}: «{$habla}»";
        return $resto === '' ? $salida : "$salida $resto";
    }

    /** Las tablas y los pronombres pegados al verbo, palabra por palabra. */
    public function modernizar(string $texto): string
    {
        foreach ($this->frases as $vieja => $nueva) {
            $texto = self::reemplazarPalabra($texto, $vieja, $nueva);
        }
        return preg_replace_callback('/\b\p{L}+\b/u', function (array $m): string {
            $min = mb_strtolower($m[0]);
            $nueva = $this->palabras[$min] ?? $this->enclitico($min);
            return $nueva === null ? $m[0] : self::comoMayuscula($m[0], $nueva);
        }, $texto) ?? $texto;
    }

    /** Dialogo y tablas, en ese orden: lo que Parafrasea muestra en el estilo «moderno». */
    public function aplicar(string $texto): string
    {
        return $this->modernizar($this->dialogo($texto));
    }

    /**
     * «díjole» → «le dijo», «llegóse» → «se llegó», «seguíale» → «le seguía». Solo verbos en
     * pretérito o imperfecto: son los que llevan pronombre pegado en el español antiguo y ya no en el
     * de hoy. Los gerundios e infinitivos con pronombre («diciéndole») se dejan igual.
     */
    public function enclitico(string $w): ?string
    {
        if (!preg_match('/^(?<verbo>\p{L}{3,}?)(?<pron>les|los|las|nos|le|la|lo|se|me|te)$/u', $w, $m)
            || in_array($w, self::NO_ENCLITICOS, true)
            || in_array($m['verbo'], self::IMPERATIVOS_EN_IAR, true)) {
            return null;
        }
        $v = $m['verbo'];
        $sin = strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        if (preg_match('/[^i]ó$|ió$/u', $v) || in_array($v, ['dio', 'vio'], true)) {
            $verbo = $v;                                        // preguntóle, volvióse, diole
        } elseif (in_array($sin, self::IRREGULARES, true) && $sin !== $v) {
            $verbo = $sin;                                      // díjole → dijo, pusiéronle → pusieron
        } elseif (preg_match('/ába$|ában$/u', $v)) {
            $verbo = $sin;                                      // mirábale → miraba
        } elseif (preg_match('/(?:[^aeiou]|(?<=g)u)ían?$/u', $v) && mb_strlen($v) > 4) {
            $verbo = $v;                                        // seguíale → seguía
        } else {
            return null;
        }
        $this->permitir("{$m['pron']} $verbo");
        return "{$m['pron']} $verbo";
    }

    private function permitir(string $texto): void
    {
        preg_match_all('/\p{L}+/u', mb_strtolower($texto), $m);
        foreach ($m[0] as $w) {
            $this->permitidas[$w] = true;
        }
    }

    private static function reemplazarPalabra(string $texto, string $vieja, string $nueva): string
    {
        return preg_replace_callback(
            '/(?<!\p{L})' . preg_quote($vieja, '/') . '(?!\p{L})/iu',
            static fn (array $m): string => self::comoMayuscula($m[0], $nueva),
            $texto,
        ) ?? $texto;
    }

    private static function comoMayuscula(string $original, string $nueva): string
    {
        $primera = mb_substr($original, 0, 1);
        return $primera !== mb_strtolower($primera) ? self::mayuscula($nueva) : $nueva;
    }

    private static function mayuscula(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }
}
