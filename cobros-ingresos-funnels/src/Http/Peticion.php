<?php

declare(strict_types=1);

namespace App\Http;

use App\Dominio\Dinero;
use InvalidArgumentException;

/** Guard clauses repetidas en los controllers que buscan una entidad por id antes de operar sobre ella. */
final class Peticion
{
    /** El mayor valor de una columna INTEGER de PostgreSQL, el tipo de todos los ids. */
    private const MAXIMO_ID = 2147483647;

    /**
     * Deja $_GET/$_POST como las pantallas los esperan. Ninguna usa parametros repetidos, asi que un "?page[]=x"
     * solo puede venir de una URL armada a mano: se descarta y cada pantalla cae en su valor por defecto. Lo mismo
     * vale para lo que PostgreSQL rechaza (todo esto daba un 500): los bytes que no son UTF-8 se cambian por "?",
     * los bytes nulos se quitan y un id que no cabe en un INTEGER pasa al mayor que cabe, que no existe. No pasa a
     * "0": en el alta de un pago, boleta_id 0 quiere decir "anticipo", y un envio roto habria guardado uno.
     */
    public static function normalizarParametros(): void
    {
        $_GET = self::limpiar($_GET);
        $_POST = self::limpiar($_POST);
    }

    /**
     * @param array<mixed> $parametros
     * @return array<mixed>
     */
    private static function limpiar(array $parametros): array
    {
        $limpios = [];
        foreach ($parametros as $nombre => $valor) {
            if (!is_scalar($valor)) {
                continue;
            }
            if (is_string($valor)) {
                $valor = str_replace("\0", '', mb_scrub($valor, 'UTF-8'));
            }
            $esId = $nombre === 'id' || str_ends_with((string) $nombre, '_id');
            $limpios[$nombre] = $esId && abs((float) $valor) > self::MAXIMO_ID ? (string) self::MAXIMO_ID : $valor;
        }

        return $limpios;
    }

    /**
     * Manda al navegador a $destino y termina la peticion. Es lo ultimo que hace una pantalla despues de
     * guardar (o de reconocer un reenvio): sin esto, cada una repetia header('Location: ...') seguido de
     * un exit que nadie podia olvidar. Al devolver `never`, el analisis sabe que el codigo de abajo no corre.
     */
    public static function redirigir(string $destino): never
    {
        header('Location: ' . $destino);
        exit;
    }

    /** El id de la ruta actual, ya sea de un link (?id=) o de un form (name="id"). */
    public static function id(): int
    {
        return (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    }

    /**
     * Si $entidad es null, manda un 404 con $mensaje y devuelve true (el
     * caller debe hacer return enseguida). Devuelve false si existe.
     *
     * @phpstan-assert-if-false !null $entidad
     */
    public static function abortarSiNoExiste(?array $entidad, string $mensaje): bool
    {
        if ($entidad !== null) {
            return false;
        }
        http_response_code(404);
        echo $mensaje;
        return true;
    }

    /**
     * Igual que abortarSiNoExiste() pero con 409, para bloquear una accion
     * cuando $condicion se cumple (ej. la boleta o el pago ya esta anulado).
     */
    public static function abortarSiConflicto(bool $condicion, string $mensaje): bool
    {
        if (!$condicion) {
            return false;
        }
        http_response_code(409);
        echo $mensaje;
        return true;
    }

    /**
     * El monto del formulario, redondeado al centavo (solo hay algo que redondear con cuatro decimales o
     * mas: con tres Dinero::deTexto() no adivina). Si el campo falta o no es un monto (con coma, con letras
     * o con tres decimales justos) devuelve 0: Validacion::faltanCampos() ya rechaza un monto fuera de rango
     * con el mismo mensaje de "monto valido", asi que el formulario vuelve con su error en vez de guardar
     * otra cantidad.
     */
    public static function monto(string $campo = 'monto', int $decimales = 2): float
    {
        try {
            return round(Dinero::deTexto((string) ($_POST[$campo] ?? ''), $decimales), max($decimales, 2));
        } catch (InvalidArgumentException) {
            return 0.0;
        }
    }
}
