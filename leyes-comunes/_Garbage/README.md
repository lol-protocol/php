# _Garbage

Lo que `privacy-laws/`, `copyright-laws/` y `leyes-comunes/` tenían sin uso, movido aquí el 23 dic 2026 a pedido de la persona en
vez de borrarlo.

**No es parte de los módulos.** Nada lo carga, no se prueba y `copiar-web.js` solo copia `web/`, no esta carpeta, así que puede
quedar atrás respecto al resto. Son fragmentos: cada archivo tiene la ruta del que lo contenía dentro de `leyes-comunes/`, y para
reactivar algo se devuelve a ese archivo.

| Qué | Archivo | Por qué estaba sin uso |
|---|---|---|
| Lista de sugerencias `.suggestions-list` | `web/app/styles/search.css` | El buscador sugiere con el `<datalist>` del navegador. |
| Fila `.empty-state` | `web/app/styles/search.css` | La página usa `.empty-state-block` (`components.css`). |
| `.hidden`, `.mt-1`, `.mt-2`, `.mb-1` y `.mb-2` | `web/app/styles/base.css` | Ninguna página las usa; se oculta con el atributo `hidden`. |
| Colores del gráfico con `data-theme="dark"` | `web/app/styles/chart/frame.css` | Nada pone `data-theme`: el modo oscuro sale de la preferencia del sistema. |
| 5 variables CSS (`--color-success`, `--color-danger`, `--color-dark`, `--box-shadow-lg`, `--transition-base`) | `web/app/styles/base.css` | Ninguna regla las lee. |
| `LEGACY_MASTER_CSVS` y `showMaster()` | `js/record-changes/record.js` | Leían el CSV maestro en su ruta anterior a #1014 (17 dic 2026). Sin esto, `npm run changes -- --since=` no acepta una revisión anterior a esa fecha. |
| `$run['problems']` | `php/cache-texts/job-result.php` | Se escribía y nadie lo leía: el motivo ya se imprime. |
| `filters-synthetic.js` | `tests/helpers/filters-synthetic.js` | Era igual en los dos módulos (aquí hay una copia) y ninguna prueba lo usaba. |
| Tablas `law_requirements`, `exemptions` y `treaties` | `privacy-laws/database_schema.sql` | El importador no las llenaba: siempre 0 filas. Los marcos internacionales están en la columna `frameworks`. |
| Tablas `material_protections`, `treaty_memberships` y `author_rights` | `copyright-laws/database_schema.sql` | Igual: siempre 0 filas. Los tratados están en la columna `treaties_signatory`. |
| Vistas `v_material_protections_summary` y `v_treaty_overview`, columna `material_types` de `v_protection_terms`, un índice y 2 consultas de ejemplo | `copyright-laws/database_schema.sql` | Leían esas tablas: salían vacías o en 0. |
| Índices `idx_code`, `idx_name` e `idx_country` / `idx_jurisdiction` | `database_schema.sql` de los dos módulos | Otro índice ya los cubre. |
| 6 `.gitkeep` | `privacy-laws/` y `copyright-laws/`, en `docs/`, `specs/` y `src/` | `docs/` ya tiene archivos; `specs/` y `src/` estaban vacías y dejan de existir en git. |
| 4 `.gitkeep` | `privacy-laws/` y `copyright-laws/`, en `app/` y `scripts/` | Las dos carpetas ya tienen archivos. |
