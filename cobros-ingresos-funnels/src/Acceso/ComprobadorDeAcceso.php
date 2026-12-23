<?php

declare(strict_types=1);

namespace App\Acceso;

use InvalidArgumentException;

/**
 * Comprueba, desde afuera, que el panel no responde a quien llega sin credenciales.
 *
 * El panel no tiene login (ver README): quien llegue a la URL ve los datos de los clientes
 * y puede crear y anular cosas. Lo que lo cubre es el servidor web (autenticacion basica,
 * una lista de IPs, una VPN), y un error de configuracion ahi no se nota hasta que alguien
 * entra. Esto pide varias pantallas sin enviar ninguna credencial y dice si alguna contesta.
 *
 * - Una pantalla que contesta 2xx esta ABIERTA: no hay proteccion (o esta puesta solo sobre
 *   parte de las rutas).
 * - 401 o 403 en todas: protegido.
 * - Cualquier otra cosa (una redireccion, un 404, un 500, que no se pueda conectar) no
 *   prueba nada en ningun sentido: el resultado es inconcluso. Una redireccion de http a
 *   https es lo mas comun: hay que probar con la direccion https.
 *
 * Si el acceso se limita por IP, hay que correrlo desde una direccion que NO este permitida:
 * desde una permitida el panel contesta y parece abierto.
 */
final class ComprobadorDeAcceso
{
    public const PROTEGIDO = 'protegido';
    public const ABIERTO = 'abierto';
    public const INCONCLUSO = 'inconcluso';

    /** Pantallas con datos que se piden sin credenciales (una de cada tipo: listado, ficha, auditoria...). */
    public const RUTAS = ['/', '/?page=dashboard', '/?page=clientes', '/?page=cliente&id=1', '/?page=pagos', '/?page=auditoria', '/?page=cliente-nuevo'];

    /** @var callable(string): array{estado: ?int, destino: ?string, error: ?string} */
    private $pedir;

    /** @param (callable(string): array{estado: ?int, destino: ?string, error: ?string})|null $pedir como pedir una URL (para probarlo sin red) */
    public function __construct(?callable $pedir = null)
    {
        $this->pedir = $pedir ?? [self::class, 'pedirPorHttp'];
    }

    /**
     * @return array{
     *     resultado: string,
     *     pantallas: list<array{ruta: string, url: string, estado: ?int, veredicto: string, detalle: ?string}>
     * }
     * @throws InvalidArgumentException si $base no es una direccion http(s)
     */
    public function comprobar(string $base): array
    {
        $base = self::normalizar($base);

        $pantallas = [];
        $hayAbiertas = false;
        $todasProtegidas = true;
        foreach (self::RUTAS as $ruta) {
            $url = $base . $ruta;
            $respuesta = ($this->pedir)($url);
            $estado = $respuesta['estado'];

            if ($estado === 401 || $estado === 403) {
                $veredicto = self::PROTEGIDO;
                $detalle = null;
            } elseif ($estado !== null && $estado >= 200 && $estado < 300) {
                $veredicto = self::ABIERTO;
                $detalle = 'contesta sin pedir credenciales';
                $hayAbiertas = true;
                $todasProtegidas = false;
            } else {
                $veredicto = self::INCONCLUSO;
                $detalle = match (true) {
                    $estado === null => $respuesta['error'] ?? 'no se pudo conectar',
                    $estado >= 300 && $estado < 400 => 'redirige a ' . ($respuesta['destino'] ?? '(sin destino)') . ': probá con esa dirección',
                    default => "contesta {$estado}: no prueba que esté protegida",
                };
                $todasProtegidas = false;
            }

            $pantallas[] = ['ruta' => $ruta, 'url' => $url, 'estado' => $estado, 'veredicto' => $veredicto, 'detalle' => $detalle];
        }

        return [
            'resultado' => $hayAbiertas ? self::ABIERTO : ($todasProtegidas ? self::PROTEGIDO : self::INCONCLUSO),
            'pantallas' => $pantallas,
        ];
    }

    /**
     * La direccion sin barra final, con esquema y servidor: ver DireccionDelPanel.
     *
     * @throws InvalidArgumentException
     */
    public static function normalizar(string $base): string
    {
        return DireccionDelPanel::normalizar($base);
    }

    /**
     * Un GET sin credenciales y sin seguir redirecciones: ver PedidoSinCredenciales.
     *
     * @return array{estado: ?int, destino: ?string, error: ?string}
     */
    public static function pedirPorHttp(string $url): array
    {
        return PedidoSinCredenciales::get($url);
    }
}
