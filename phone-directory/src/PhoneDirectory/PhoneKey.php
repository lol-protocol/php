<?php

namespace PhoneDirectory;

/** El teléfono como se compara para saber si dos entradas lo comparten: sin signos ni prefijo internacional. */
final class PhoneKey
{
	// Prefijos de país que se quitan cuando el número empieza por «+» o «00». Ninguno es el comienzo de otro.
	private const COUNTRY_CODES = '1|30|31|32|33|34|39|41|43|44|45|46|47|48|49|51|52|53|54|55|56|57|58|61|64|81|86|351|353|502|503|504|505|506|507|591|593|595|598';

	/**
	 * «+34 91 234», «0034-91.234» y «91 234» dan lo mismo, igual que «+33 1 42» y «01 42» (el 0 nacional se quita).
	 * Con letras (centrales como «BUtterfield 8-4521») se conservan. Devuelve '' si no queda ningún dígito.
	 * Ante la duda iguala de más: eso oculta una entrada, nunca la muestra.
	 */
	public static function of(?string $phone): string
	{
		$text = trim($phone ?? '');
		if (preg_match('/\p{L}/u', $text) === 1) {
			return LinkText::normalize($text);
		}

		$digits = LinkText::phone($text);
		if (str_starts_with($text, '+') || str_starts_with($digits, '00')) {
			$international = ltrim($digits, '0');
			$digits = preg_replace('/^(?:' . self::COUNTRY_CODES . ')/', '', $international) ?? $international;
		} elseif (strlen($digits) === 11 && $digits[0] === '1') {
			$digits = substr($digits, 1); // «1-555-123-4567», como se marca en Estados Unidos
		}

		return ltrim($digits, '0');
	}
}
