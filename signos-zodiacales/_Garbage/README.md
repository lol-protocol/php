# _Garbage

Código de `signos-zodiacales/` que nadie usaba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué estaba sin uso |
|---|---|---|---|
| Tramos con fechas reales, en PHP: `diasEntre()`, `inicioDelSigno()`, `finDelSigno()`, `tramosDesde()` y `mesDia()` | `php/src/Nucleo/Tramos.php` | 54 | Desde la 1.3.1 los tramos se calculan con un año fijo de 365 días y no dependen del bisiesto. |
| Lo mismo en Python: `_inicio_del_signo()`, `_fin_del_signo()` y `_tramos_desde()` | `zodiaco_nucleo/tramos.py` | 24 | Igual. |
