<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Dominio\ClienteMenorDeEdad;
use App\Nucleo\Database;
use App\Http\EnvioUnico;
use App\Dominio\MayoriaDeEdad;
use App\Dominio\ReglasDeCliente;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Dominio\RangoEdad;
use App\Repositories\AnonimizacionRepository;
use App\Repositories\AuditoriaRepository;
use App\Repositories\BoletaRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\FunnelRepository;
use App\Repositories\NotaCreditoRepository;
use App\Repositories\PagoRepository;
use App\Repositories\PaisRepository;
use App\Dominio\Validacion;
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

    /**
     * Anonimizar a un cliente (migracion 022): confirmar escribiendo su email. Se borran nombre, email y ciudad (y los del funnel) y se
     * puede deshacer durante AnonimizacionRepository::PLAZO_DIAS dias. La auditoria dice que se hizo, sin datos personales.
     */
    public function anonimizar(): void
    {
        $id = Peticion::id();
        $cliente = (new ClienteRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($cliente, 'Cliente no encontrado.')) {
            return;
        }
        if ($cliente['anonimizado_en'] !== null) {
            Peticion::redirigir('?page=cliente&id=' . $id);
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $escrito = trim((string) ($_POST['confirmar_email'] ?? ''));
            if (mb_strtolower($escrito) !== mb_strtolower((string) $cliente['email'])) {
                $error = 'El email que escribiste no es el del cliente: no se anonimizó.';
            } else {
                (new AnonimizacionRepository())->anonimizarYAuditar($id, 'desde la pantalla');
                Peticion::redirigir('?page=cliente&id=' . $id . '&anonimizado=' . $id);
            }
        }

        View::render('clientes/anonimizar', [
            'cliente' => $cliente,
            'plazoDias' => AnonimizacionRepository::PLAZO_DIAS,
            'error' => $error,
            'activePage' => 'clientes',
            'titulo' => 'Anonimizar cliente',
        ]);
    }

    /**
     * Corregir a mano el rango de edad de un cliente (migracion 023): el tramo no envejece solo y nada permitia cambiarlo. Se elige entre los
     * tramos de un adulto; no se pide la fecha de nacimiento. La auditoria dice el tramo de antes y el de despues, sin datos personales.
     */
    public function corregirRango(): void
    {
        $id = Peticion::id();
        $cliente = (new ClienteRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($cliente, 'Cliente no encontrado.')) {
            return;
        }
        if ($cliente['anonimizado_en'] !== null) {
            Peticion::redirigir('?page=cliente&id=' . $id);
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $rango = (string) ($_POST['rango_de_edad'] ?? '');
            if (!in_array($rango, RangoEdad::ADULTOS, true)) {
                $error = 'Elegí uno de los rangos de edad de la lista.';
            } else {
                $cambio = Database::transaccion(static function () use ($id, $rango): ?string {
                    $antes = (new ClienteRepository())->corregirRango($id, $rango);
                    if ($antes !== null) {
                        AuditoriaRepository::auditar('editar', 'cliente', $id, sprintf('Cliente #%d: rango de edad %s -> %s', $id, $antes, $rango));
                    }

                    return $antes;
                });
                if ($cambio === null) {
                    $error = 'El cliente ya no se puede editar (se anonimizó mientras tanto).';
                } else {
                    Peticion::redirigir('?page=cliente&id=' . $id . '&rango=' . $id);
                }
            }
        }

        View::render('clientes/rango', [
            'cliente' => $cliente,
            'rangos' => RangoEdad::ADULTOS,
            'error' => $error,
            'activePage' => 'clientes',
            'titulo' => 'Corregir rango de edad',
        ]);
    }

    /** El id entero positivo del parametro $nombre de la URL, o null: lo que no es un id se ignora, igual que en Avisos. */
    private static function idEnLaUrl(string $nombre): ?int
    {
        $id = filter_var(trim((string) ($_GET[$nombre] ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);

        return $id === false ? null : $id;
    }

    public function deshacerAnonimizacion(): void
    {
        $id = Peticion::id();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Peticion::redirigir('?page=cliente&id=' . $id);
        }

        try {
            $hecho = (new AnonimizacionRepository())->deshacerYAuditar($id, 'desde la pantalla');
        } catch (\PDOException) {
            // El email original lo tomo otro cliente mientras tanto (unico): no se cambia nada.
            Peticion::redirigir('?page=cliente&id=' . $id . '&sin_restaurar=' . $id);
        }
        Peticion::redirigir('?page=cliente&id=' . $id . ($hecho ? '&restaurado=' : '&sin_restaurar=') . $id);
    }

    public function nuevo(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = EnvioUnico::tokenRecibido();
            // Mismo formulario enviado otra vez (doble clic): el cliente ya
            // se creo, se redirige igual que la primera vez.
            EnvioUnico::redirigirSiYaSeUso($token);

            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $paisCodigo = (string) ($_POST['pais_codigo'] ?? '');
            $ciudad = trim((string) ($_POST['ciudad'] ?? ''));
            $idioma = ReglasDeCliente::normalizarIdioma((string) ($_POST['idioma'] ?? ''));
            $genero = trim((string) ($_POST['genero'] ?? ''));
            $fechaNacimiento = (string) ($_POST['fecha_nacimiento'] ?? '');
            $segmento = trim((string) ($_POST['segmento'] ?? ''));
            $sinRestricciones = ($_POST[ReglasDeCliente::CAMPO_SIN_RESTRICCIONES] ?? '') === '1';
            // Vacio = no eligio: se usa el valor por defecto. Cualquier otro texto tiene que estar en la lista.
            $genero = $genero === '' ? 'No especifica' : $genero;
            $segmento = $segmento === '' ? 'general' : $segmento;
            $idioma = $idioma === '' ? 'Espanol' : $idioma;

            $pais = (new PaisRepository())->mayoriaDeEdad($paisCodigo);
            if ($token === null) {
                $error = EnvioUnico::MENSAJE_SIN_TOKEN;
            } elseif (($errorDelAlta = ReglasDeCliente::errorDelAlta(
                compact('nombre', 'email', 'paisCodigo', 'ciudad', 'idioma', 'genero', 'fechaNacimiento', 'segmento', 'sinRestricciones'),
                $pais,
                new DateTimeImmutable('today')
            )) !== null) {
                $error = $errorDelAlta;
            } else {
                try {
                    $destino = EnvioUnico::ejecutar($token, static function () use ($nombre, $email, $segmento, $paisCodigo, $ciudad, $idioma, $genero, $fechaNacimiento): string {
                        $id = (new ClienteRepository())->crear([
                            'nombre' => $nombre,
                            'email' => $email,
                            'segmento' => $segmento,
                            'fecha_alta' => date('Y-m-d'),
                            'pais_codigo' => $paisCodigo,
                            'ciudad' => $ciudad,
                            'idioma' => $idioma,
                            'genero' => $genero,
                            'fecha_nacimiento' => $fechaNacimiento,
                        ]);
                        AuditoriaRepository::auditar('crear', 'cliente', $id, "Cliente #{$id}: {$nombre} ({$email}). " . ReglasDeCliente::DECLARACION_AUDITADA);

                        return '?page=cliente&id=' . $id . '&creado=1';
                    });
                    Peticion::redirigir($destino);
                } catch (ClienteMenorDeEdad $e) {
                    // La validacion de arriba ya lo habria dicho: esto es por si el repositorio y el controlador se desfasan.
                    $error = $e->getMessage();
                } catch (\PDOException $e) {
                    $error = Validacion::mensajeDeConflicto($e, 'cliente');
                }
            }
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
