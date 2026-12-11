<?php
// AAAA-MM-DD → AAAA-MM-DD; vacío o N/A → null.

trait Fechas
{
    /**
     * AAAA-MM-DD → AAAA-MM-DD; vacío o N/A → null. Cualquier otra cosa lanza una excepción: antes una
     * fecha mal escrita se convertía en NULL sin avisar.
     */
    public static function parseFecha(?string $valor): ?string
    {
        $valor = trim((string) $valor);
        if ($valor === '' || $valor === 'N/A') {
            return null;
        }
        $fecha = DateTime::createFromFormat('!Y-m-d', $valor);
        $errores = DateTime::getLastErrors();
        if ($fecha === false || ($errores && ($errores['warning_count'] || $errores['error_count'])) || $fecha->format('Y-m-d') !== $valor) {
            throw new InvalidArgumentException("fecha no válida «{$valor}» (se espera AAAA-MM-DD)");
        }
        return $valor;
    }
}
