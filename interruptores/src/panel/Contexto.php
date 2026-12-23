<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

use LolProtocol\Interruptores\Archivos;
use LolProtocol\Interruptores\Tiempo;
use LolProtocol\Interruptores\Escenas;
use LolProtocol\Interruptores\Interruptores;
use LolProtocol\Interruptores\Ip;
use LolProtocol\Interruptores\Programados;
use LolProtocol\Interruptores\RegistroJsonl;
use LolProtocol\Interruptores\Usuarios;

/** Rutas y objetos que usa el panel en cada petición, para pasarlos juntos en vez de como variables sueltas. */
final class Contexto
{
    public readonly string $var;
    public readonly string $rutaCatalogo;
    public readonly string $rutaEstado;
    public readonly string $rutaEscenas;
    public readonly Usuarios $usuarios;
    public readonly RegistroJsonl $accesos;
    public readonly int $caducidad;
    public readonly string $origen;

    public function __construct()
    {
        $raiz = dirname(__DIR__, 2);
        $this->var = Archivos::carpetaVar();
        $this->rutaCatalogo = $raiz . '/catalogo.json';
        $this->rutaEstado = $this->var . '/estado.json';
        $this->rutaEscenas = $raiz . '/escenas.json';
        $this->usuarios = new Usuarios($this->var . '/usuarios.json');
        $this->accesos = new RegistroJsonl($this->var . '/accesos.jsonl');
        $this->caducidad = max(1, (int) (getenv('INTERRUPTORES_CADUCIDAD') ?: 1800));
        $this->origen = Ip::enmascarar((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    public function interruptores(): Interruptores
    {
        return new Interruptores($this->rutaCatalogo, $this->rutaEstado);
    }

    public function escenas(Interruptores $interruptores): Escenas
    {
        return new Escenas($this->rutaEscenas, $interruptores, $this->var . '/ultima-escena.json');
    }

    public function programados(): Programados
    {
        return new Programados($this->var . '/programados.json');
    }

    /** Un evento de acceso: nunca lleva claves; la IP ya viene enmascarada y el nombre solo si es válido. */
    public function registrarAcceso(string $evento, string $usuario = ''): void
    {
        $this->accesos->anotar([
            'ts' => Tiempo::iso(),
            'evento' => $evento,
            'usuario' => preg_match(Usuarios::NOMBRE_VALIDO, $usuario) === 1 ? $usuario : '(no válido)',
            'origen' => $this->origen,
        ]);
    }
}
