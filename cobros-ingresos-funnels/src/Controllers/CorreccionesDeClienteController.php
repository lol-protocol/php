<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Nucleo\Database;
use App\Dominio\RangoEdad;
use App\Http\Peticion;
use App\Operaciones\CorreccionDeRango;
use App\Repositories\Clientes\AnonimizacionRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Vista\View;
use PDOException;

/** Las correcciones sobre un cliente que ya existe: anonimizarlo, deshacerlo y corregir su rango de edad. */
final class CorreccionesDeClienteController
{
    /**
     * Anonimizar a un cliente (migracion 022): confirmar escribiendo su email. Se borran nombre, email y ciudad (y los del funnel) y se
     * puede deshacer durante AnonimizacionRepository::PLAZO_DIAS dias. La auditoria dice que se hizo, sin datos personales.
     */
    public function anonimizar(): void
    {
        $id = Peticion::id();
        $cliente = self::clienteCorregible($id);
        if ($cliente === null) {
            return;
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
        $cliente = self::clienteCorregible($id);
        if ($cliente === null) {
            return;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $rango = (string) ($_POST['rango_de_edad'] ?? '');
            if (!in_array($rango, RangoEdad::ADULTOS, true)) {
                $error = 'Elegí uno de los rangos de edad de la lista.';
            } else {
                $cambio = CorreccionDeRango::corregir($id, $rango);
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

    public function deshacerAnonimizacion(): void
    {
        $id = Peticion::id();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Peticion::redirigir('?page=cliente&id=' . $id);
        }

        try {
            $hecho = (new AnonimizacionRepository())->deshacerYAuditar($id, 'desde la pantalla');
        } catch (PDOException $e) {
            if (!Database::esValorRepetido($e)) {
                throw $e;
            }
            // El email original lo tomo otro cliente mientras tanto (unico): no se cambia nada.
            Peticion::redirigir('?page=cliente&id=' . $id . '&sin_restaurar=' . $id);
        }
        Peticion::redirigir('?page=cliente&id=' . $id . ($hecho ? '&restaurado=' : '&sin_restaurar=') . $id);
    }

    /**
     * El cliente que se va a corregir, o null si no existe (ya se respondio el 404: solo queda volver). Uno anonimizado no se
     * corrige: se vuelve a su ficha.
     *
     * @return array<string, mixed>|null
     */
    private static function clienteCorregible(int $id): ?array
    {
        $cliente = (new ClienteRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($cliente, 'Cliente no encontrado.')) {
            return null;
        }
        if ($cliente['anonimizado_en'] !== null) {
            Peticion::redirigir('?page=cliente&id=' . $id);
        }

        return $cliente;
    }
}
