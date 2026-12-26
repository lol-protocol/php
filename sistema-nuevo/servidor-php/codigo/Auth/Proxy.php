<?php

declare(strict_types=1);

namespace SistemaNuevo\Auth;

/**
 * Qué pasa detrás de un proxy web (nginx en el mismo servidor, con TLS). Sus cabeceras X-Forwarded-* solo se creen si
 * el pedido llega de la propia máquina: desde afuera cualquiera las puede inventar.
 */
final class Proxy
{
	/** La IP de quien pide: detrás del proxy, la última de X-Forwarded-For (la que agregó el proxy). */
	public static function ipCliente(): string
	{
		$lista = explode(',', self::_cabecera('HTTP_X_FORWARDED_FOR'));
		$ip = trim((string) end($lista));

		if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
			return $ip;
		}

		return $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
	}

	/** ¿El navegador habló por HTTPS, directo o con el proxy? */
	public static function esHttps(): bool
	{
		$directo = $_SERVER['HTTPS'] ?? '';

		return ($directo !== '' && $directo !== 'off') || self::_cabecera('HTTP_X_FORWARDED_PROTO') === 'https';
	}

	/** Una cabecera del proxy, o '' si el pedido no viene de la propia máquina. */
	private static function _cabecera(string $nombre): string
	{
		$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

		return $local ? (string) ($_SERVER[$nombre] ?? '') : '';
	}
}
