<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Http\EnvioUnico;
use App\Dominio\MayoriaDeEdad;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Operaciones\AltaDeCliente;
use App\Repositories\AnonimizacionRepository;
use App\Repositories\BoletaRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\FunnelRepository;
use App\Repositories\NotaCreditoRepository;
use App\Repositories\PagoRepository;
use App\Repositories\PaisRepository;
use App\Vista\View;
use DateTimeImmutable;

final class ClientesController
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $pagina = Paginacion::pagina();
        $listado = (new ClienteRepository())->buscar($q, $pagina);

        View::render('clientes/listado', [
            'q' => $q,
            'pagina' => $listado['pagina'],
            'clientes' => $listado['filas'],
            'totalClientes' => $listado['total'],
            'totalPaginas' => $listado['totalPaginas'],
            'activePage' => 'clientes',
            'titulo' => 'Clientes',
        ]);
    }

    public function ficha(): void
    {
        $id = Peticion::id();
        $cliente = (new ClienteRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($cliente, 'Cliente no encontrado.')) {
            return;
        }

        View::render('clientes/ficha', [
            'cliente' => $cliente,
            'boletas' => (new BoletaRepository())->porCliente($id),
            'pagos' => (new PagoRepository())->porCliente($id),
            'notasCredito' => (new NotaCreditoRepository())->porCliente($id),
            'viajeFunnel' => (new FunnelRepository())->viajeDeCliente($id),
            'deshacibleHasta' => (new AnonimizacionRepository())->deshacibleHasta($id),
            'avisos' => [
                ...Avisos::confirmaciones('cliente'),
                ...(self::idEnLaUrl('sin_restaurar') === null ? [] : [Avisos::atencion(
                    'No se pudo deshacer la anonimización: el plazo venció, o el email original ya lo usa otro cliente.'
                )]),
            ],
            'activePage' => 'clientes',
            'titulo' => $cliente['nombre'],
        ]);
    }

    /** El id entero positivo del parametro $nombre de la URL, o null: lo que no es un id se ignora, igual que en Avisos. */
    private static function idEnLaUrl(string $nombre): ?int
    {
        $id = filter_var(trim((string) ($_GET[$nombre] ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);

        return $id === false ? null : $id;
    }

    public function nuevo(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = EnvioUnico::tokenRecibido();
            // Mismo formulario enviado otra vez (doble clic): el cliente ya
            // se creo, se redirige igual que la primera vez.
            EnvioUnico::redirigirSiYaSeUso($token);

            $resultado = AltaDeCliente::desdeFormulario($_POST, $token);
            if (isset($resultado['redireccion'])) {
                Peticion::redirigir($resultado['redireccion']);
            }
            $error = $resultado['error'];
        }

        $paises = new PaisRepository();

        View::render('clientes/alta', [
            'paises' => $paises->listado(),
            'idiomas' => (new ClienteRepository())->idiomasEnUso(),
            'generos' => ClienteRepository::GENEROS,
            'segmentos' => ClienteRepository::SEGMENTOS,
            // El selector de fecha no sabe todavia el pais: topa en la edad mas baja, y el servidor exige la del pais elegido.
            'nacimientoMasReciente' => MayoriaDeEdad::nacimientoMasReciente(new DateTimeImmutable('today'), $paises->menorMayoriaDeEdad()),
            'mayoriaDeEdadPorPais' => $paises->conMayoriaDeEdadDistinta(),
            'error' => $error,
            'activePage' => 'clientes',
            'titulo' => 'Nuevo cliente',
        ]);
    }
}
