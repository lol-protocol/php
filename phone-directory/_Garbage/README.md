# _Garbage

Código de `phone-directory/` que nadie usaba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué estaba sin uso |
|---|---|---|---|
| `ParserConfig` | `src/PhoneDirectory/Config/ParserConfig.php` | 49 | Los valores que describe viven como constantes donde se aplican; ninguna clase la leía. |
| `findMany()` y `getAllOrdered()` | `src/PhoneDirectory/Database/RowQueries.php` | 28 | Los buscadores y `getAll()` pasan por `queryShown()`. **Ojo:** devuelven todas las filas sin el filtro de privacidad. |
| `SQL_BACKFILL_NOT_NULL_ERROR` y `QUERY_GET_ALL` | `src/PhoneDirectory/DatabaseConstants.php` | 3 | La primera es el nombre viejo de `ERROR_BACKFILL_QUERY_FAILED`; la segunda solo la leía `getAllOrdered()`. |
| `extractStreet()` | `src/PhoneDirectory/Parser/PhoneDirectoryParser.php` | 11 | `BlockReader` lee la calle de `LineFacts`, que pregunta a `StreetRules`. |
