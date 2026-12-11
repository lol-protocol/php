<?php
declare(strict_types=1);

namespace ChatLibros\Web;

use ChatLibros\Chat\Dialogo;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Ia\Generador;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;

/**
 * La API JSON de la página web (web/api.php es una envoltura fina de esta clase, para poder
 * probarla sin servidor).
 *
 *   GET  api.php?accion=libros      → los libros que se pueden elegir (con su idioma y si tienen estilos), los textos de la
 *                                     página en los idiomas de esos libros y si hay IA disponible
 *   POST api.php?accion=preguntar   → {libro, pregunta, modo: "sin-ia"|"ia", estilo: "moderno"|"original" (opcional), historial: [...]}
 *
 * Está pensada para correr en tu propio computador (php -S 127.0.0.1:8080), no en internet:
 *  - Solo acepta pedidos cuyo Host sea localhost, 127.0.0.1 o [::1] (contra «DNS rebinding»), y si
 *    traen Origin, que sea el mismo sitio (contra páginas ajenas que le escriban a tu servidor).
 *  - El POST exige application/json: un formulario de otra página no puede mandarlo sin pasar por
 *    CORS, y esta API no manda cabeceras CORS.
 *  - El libro (o la colección) se elige de una lista (datos/estaticos/ejemplos/ y datos/dinamicos/mis-libros/), nunca por una ruta que mande el cliente.
 *  - Todo tiene tope de tamaño: el modo con IA gasta saldo de tu clave.
 *
 * @phpstan-import-type Turno from Dialogo
 * @phpstan-type RespuestaHttp array{codigo:int, cuerpo:array<string,mixed>}
 */
final class Api
{
    public const MAX_PREGUNTA = 500;
    public const MAX_CUERPO = 65536;
    public const MAX_TURNO = 2000;

    /**
     * @param string $raiz carpeta del proyecto (la que tiene datos/estaticos/ejemplos/, datos/dinamicos/mis-libros/ y datos/)
     * @param Generador|null $generador lo que redacta en modo IA; null usa GeneradorClaude si está disponible (las pruebas pasan uno falso)
     */
    public function __construct(private readonly string $raiz, private readonly ?Generador $generador = null)
    {
    }

    /**
     * @param array<string,string> $cabeceras con los nombres en minúsculas
     * @return RespuestaHttp
     */
    public function manejar(string $metodo, string $accion, array $cabeceras, string $cuerpo): array
    {
        $rechazo = $this->rechazarSiNoEsLocal($cabeceras);
        if ($rechazo !== null) {
            return $rechazo;
        }
        if ($accion === 'libros') {
            return $metodo === 'GET' ? $this->listar() : self::error(405, 'Usa GET.');
        }
        if ($accion === 'preguntar') {
            return $metodo === 'POST' ? $this->preguntar($cabeceras, $cuerpo) : self::error(405, 'Usa POST.');
        }
        return self::error(404, 'Acción desconocida.');
    }

    private function biblioteca(): Biblioteca
    {
        return new Biblioteca($this->raiz);
    }

    /** @return list<string> ids de libro: rutas relativas a la raíz, como «datos/estaticos/ejemplos/muestra.txt» o «datos/dinamicos/mis-libros/Elena Varela» (una colección) */
    public function idsDeLibros(): array
    {
        return $this->biblioteca()->ids();
    }

    /** @return RespuestaHttp */
    private function listar(): array
    {
        $biblioteca = $this->biblioteca();
        $libros = [];
        foreach ($biblioteca->ids() as $id) {
            try {
                $libro = $biblioteca->cargar($id);
            } catch (\RuntimeException $e) {
                // Un EPUB que no se puede leer no tumba la lista: aparece con su motivo y no se puede elegir.
                $libros[] = ['id' => $id, 'titulo' => basename($id), 'autor' => '', 'idioma' => 'es', 'estilos' => false, 'pasajes' => 0, 'libros' => 0, 'error' => $e->getMessage()];
                continue;
            }
            $libros[] = [
                'id' => $id, 'titulo' => $libro->titulo, 'autor' => $libro->autor,
                'idioma' => Idioma::cargar($libro->idioma)->codigo, 'estilos' => $biblioteca->modernizador($id) !== null,
                'pasajes' => count($libro->pasajes), 'libros' => count($libro->obras),
            ];
        }
        $motivo = $this->generador !== null ? null : GeneradorClaude::motivoNoDisponible();
        // Los textos de la página, en cada idioma que aparece (y en español, que es el de respaldo).
        $textos = [Idioma::PREDETERMINADO => Idioma::predeterminado()->textosWeb()];
        foreach ($libros as $l) {
            $textos[$l['idioma']] ??= Idioma::cargar($l['idioma'])->textosWeb();
        }
        return ['codigo' => 200, 'cuerpo' => [
            'libros' => $libros,
            'textos' => $textos,
            'ia' => ['disponible' => $motivo === null, 'motivo' => $motivo],
        ]];
    }

    /**
     * @param array<string,string> $cabeceras
     * @return RespuestaHttp
     */
    private function preguntar(array $cabeceras, string $cuerpo): array
    {
        if (!str_starts_with(strtolower($cabeceras['content-type'] ?? ''), 'application/json')) {
            return self::error(415, 'El cuerpo debe ser application/json.');
        }
        if (strlen($cuerpo) > self::MAX_CUERPO) {
            return self::error(413, 'El pedido es demasiado grande.');
        }
        $datos = json_decode($cuerpo, true);
        if (!is_array($datos)) {
            return self::error(400, 'El cuerpo no es un JSON válido.');
        }

        $id = $datos['libro'] ?? null;
        if (!is_string($id) || !in_array($id, $this->idsDeLibros(), true)) {
            return self::error(404, self::idiomaDe($datos['pregunta'] ?? null)->mensaje('error.libro'));
        }
        $pregunta = $datos['pregunta'] ?? null;
        if (!is_string($pregunta) || trim($pregunta) === '') {
            return self::error(400, Idioma::predeterminado()->mensaje('vacia'));
        }
        if (mb_strlen($pregunta) > self::MAX_PREGUNTA) {
            return self::error(400, self::idiomaDe($pregunta)->mensaje('error.larga', ['max' => (string) self::MAX_PREGUNTA]));
        }
        $modo = $datos['modo'] ?? 'sin-ia';
        if ($modo !== 'sin-ia' && $modo !== 'ia') {
            return self::error(400, 'El modo debe ser «sin-ia» o «ia».');
        }
        $estilo = $datos['estilo'] ?? Parafraseador::MODERNO;
        if (!Parafraseador::esEstilo($estilo)) {
            return self::error(400, 'El estilo debe ser «moderno» o «original».');
        }
        $historial = self::historial($datos['historial'] ?? []);
        if ($historial === null) {
            return self::error(400, 'El historial no tiene el formato esperado.');
        }

        $generador = null;
        if ($modo === 'ia') {
            $generador = $this->generador;
            if ($generador === null) {
                $motivo = GeneradorClaude::motivoNoDisponible();
                if ($motivo !== null) {
                    return self::error(409, self::idiomaDe($pregunta)->mensaje('error.ia', ['motivo' => $motivo]));
                }
                $generador = new GeneradorClaude();
            }
        }

        try {
            $conversador = $this->biblioteca()->conversador($id);
        } catch (\RuntimeException $e) {
            return self::error(422, self::idiomaDe($pregunta)->mensaje('error.ilegible', ['motivo' => $e->getMessage()]));
        }
        $libro = $conversador->libro();
        // Desde aquí el libro está cargado: sus errores van en el idioma de la pregunta, y si no se distingue, en el del libro.
        $idioma = self::idiomaDe($pregunta, Idioma::cargar($libro->idioma));
        if ($libro->pasajes === []) {
            return self::error(422, $idioma->mensaje('error.sin-texto'));
        }
        $conversador->conEstilo($estilo);
        $dialogo = new Dialogo($conversador, $generador);
        return ['codigo' => 200, 'cuerpo' => $dialogo->responder(trim($pregunta), $historial)];
    }

    /**
     * @return list<Turno>|null null si no tiene el formato esperado
     */
    private static function historial(mixed $crudo): ?array
    {
        if (!is_array($crudo) || count($crudo) > 2 * Dialogo::MAX_HISTORIAL) {
            return null;
        }
        $turnos = [];
        foreach ($crudo as $turno) {
            if (!is_array($turno) || !is_string($turno['pregunta'] ?? null) || !is_string($turno['respuesta'] ?? null)
                || mb_strlen($turno['pregunta']) > self::MAX_TURNO || mb_strlen($turno['respuesta']) > self::MAX_TURNO) {
                return null;
            }
            $turnos[] = ['pregunta' => $turno['pregunta'], 'respuesta' => $turno['respuesta']];
        }
        return array_slice($turnos, -Dialogo::MAX_HISTORIAL);
    }

    /**
     * @param array<string,string> $cabeceras
     * @return RespuestaHttp|null
     */
    private function rechazarSiNoEsLocal(array $cabeceras): ?array
    {
        $host = strtolower($cabeceras['host'] ?? '');
        $nombre = (string) preg_replace('/:\d+$/', '', $host);
        if (!in_array($nombre, ['localhost', '127.0.0.1', '[::1]'], true)) {
            return self::error(403, 'Solo se atiende desde localhost.');
        }
        $origen = $cabeceras['origin'] ?? null;
        if ($origen !== null && $origen !== '') {
            $autoridad = parse_url($origen, PHP_URL_HOST);
            $puerto = parse_url($origen, PHP_URL_PORT);
            $deOrigen = strtolower((is_string($autoridad) ? $autoridad : '') . ($puerto !== null && $puerto !== false ? ':' . $puerto : ''));
            if ($deOrigen !== $host) {
                return self::error(403, 'El pedido viene de otro sitio.');
            }
        }
        return null;
    }

    /** El idioma de los errores: el de la pregunta si se distingue (con $preferido, el del libro, en los empates); si no se distingue, $preferido o español. */
    private static function idiomaDe(mixed $pregunta, ?Idioma $preferido = null): Idioma
    {
        $porDefecto = $preferido ?? Idioma::predeterminado();
        if (!is_string($pregunta) || trim($pregunta) === '') {
            return $porDefecto;
        }
        $detectado = DetectorDeIdioma::detectar($pregunta, $preferido);
        return $detectado->codigo === Idioma::GENERICO ? $porDefecto : $detectado;
    }

    /** @return RespuestaHttp */
    private static function error(int $codigo, string $mensaje): array
    {
        return ['codigo' => $codigo, 'cuerpo' => ['error' => $mensaje]];
    }
}
