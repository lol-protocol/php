<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Dominio\ClienteMenorDeEdad;
use App\Dominio\ReglasDeCliente;
use App\Dominio\Validacion;
use App\Http\EnvioUnico;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Catalogos\PaisRepository;
use DateTimeImmutable;

/**
 * Dar de alta a un cliente (ClientesController::nuevo): leer el formulario con sus valores por defecto, validarlo contra
 * la mayoria de edad del pais y crear el cliente con su auditoria, una sola vez por formulario (EnvioUnico).
 */
final class AltaDeCliente
{
    /**
     * @param array<string, mixed> $post lo que llego del formulario ($_POST)
     * @return array{redireccion: string}|array{error: string} A donde ir si quedo creado, o el mensaje para el formulario
     */
    public static function desdeFormulario(array $post, ?string $token): array
    {
        $nombre = trim((string) ($post['nombre'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $paisCodigo = (string) ($post['pais_codigo'] ?? '');
        $ciudad = trim((string) ($post['ciudad'] ?? ''));
        $idioma = ReglasDeCliente::normalizarIdioma((string) ($post['idioma'] ?? ''));
        $genero = trim((string) ($post['genero'] ?? ''));
        $fechaNacimiento = (string) ($post['fecha_nacimiento'] ?? '');
        $segmento = trim((string) ($post['segmento'] ?? ''));
        $sinRestricciones = ($post[ReglasDeCliente::CAMPO_SIN_RESTRICCIONES] ?? '') === '1';
        // Vacio = no eligio: se usa el valor por defecto. Cualquier otro texto tiene que estar en la lista.
        $genero = $genero === '' ? 'No especifica' : $genero;
        $segmento = $segmento === '' ? 'general' : $segmento;
        $idioma = $idioma === '' ? 'Espanol' : $idioma;

        $pais = (new PaisRepository())->mayoriaDeEdad($paisCodigo);
        if ($token === null) {
            return ['error' => EnvioUnico::MENSAJE_SIN_TOKEN];
        }
        $errorDelAlta = ReglasDeCliente::errorDelAlta(
            compact('nombre', 'email', 'paisCodigo', 'ciudad', 'idioma', 'genero', 'fechaNacimiento', 'segmento', 'sinRestricciones'),
            $pais,
            new DateTimeImmutable('today')
        );
        if ($errorDelAlta !== null) {
            return ['error' => $errorDelAlta];
        }

        try {
            return ['redireccion' => EnvioUnico::ejecutar($token, static function () use ($nombre, $email, $segmento, $paisCodigo, $ciudad, $idioma, $genero, $fechaNacimiento): string {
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
            })];
        } catch (ClienteMenorDeEdad $e) {
            // La validacion de arriba ya lo habria dicho: esto es por si el repositorio y el controlador se desfasan.
            return ['error' => $e->getMessage()];
        } catch (\PDOException $e) {
            // Solo el codigo: el mensaje de Postgres trae la fila, con los datos del cliente.
            error_log("La base rechazó el alta de un cliente (SQLSTATE {$e->getCode()}).");
            return ['error' => Validacion::mensajeDeConflicto($e, 'cliente')];
        }
    }
}
