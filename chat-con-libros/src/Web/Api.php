<?php
declare(strict_types=1);

namespace ChatLibros\Web;

use ChatLibros\Chat\Conversador;
use ChatLibros\Chat\Dialogo;
use ChatLibros\Ia\Generador;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Libros\Biblioteca;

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
 * @phpstan-type RespuestaHttp array{codigo:int, cuerpo:array<string,mixed>}
 */
final class Api
{
    public const MAX_PREGUNTA = 500;
    public const MAX_CUERPO = 65536;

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
        $rechazo = SoloLocal::rechazo($cabeceras);
        if ($rechazo !== null) {
            return self::error(403, $rechazo);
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
        return ['codigo' => 200, 'cuerpo' => ListaDeLibros::armar($this->biblioteca(), $this->generador !== null)];
    }

    /**
     * @param array<string,string> $cabeceras
     * @return RespuestaHttp
     */
    private function preguntar(array $cabeceras, string $cuerpo): array
    {
        try {
            $pedido = PedidoDePregunta::leer($cabeceras, $cuerpo, $this->idsDeLibros());
            $generador = $pedido->conIa ? $this->generadorPara($pedido) : null;
            $dialogo = new Dialogo($this->conversadorPara($pedido), $generador);
            return ['codigo' => 200, 'cuerpo' => $dialogo->responder($pedido->pregunta, $pedido->historial)];
        } catch (PedidoRechazado $rechazo) {
            return self::error($rechazo->codigo, $rechazo->getMessage());
        }
    }

    /** @throws PedidoRechazado si no hay IA que usar */
    private function generadorPara(PedidoDePregunta $pedido): Generador
    {
        $motivo = $this->generador === null ? GeneradorClaude::motivoNoDisponible() : null;
        if ($motivo !== null) {
            throw $pedido->rechazo(409, 'error.ia', $motivo);
        }
        return $this->generador ?? new GeneradorClaude();
    }

    /** @throws PedidoRechazado si el libro no se puede leer o no tiene texto */
    private function conversadorPara(PedidoDePregunta $pedido): Conversador
    {
        try {
            $conversador = $this->biblioteca()->conversador($pedido->libro);
        } catch (\RuntimeException $e) {
            throw $pedido->rechazo(422, 'error.ilegible', $e->getMessage());
        }
        $libro = $conversador->libro();
        if ($libro->pasajes === []) {
            throw $pedido->rechazo(422, 'error.sin-texto', delLibro: $libro->perfil());
        }
        $conversador->conEstilo($pedido->estilo);
        return $conversador;
    }

    /** @return RespuestaHttp */
    private static function error(int $codigo, string $mensaje): array
    {
        return ['codigo' => $codigo, 'cuerpo' => ['error' => $mensaje]];
    }
}
