# 🤖 Contexto para otra IA: `personas-especiales/`

Registro de exclusiones: personas que no deben mostrarse ni conectarse en un árbol. Lee antes el `CLAUDE.md` de la raíz. El detalle está en `README.md` y `docs/INTEGRACION.md`.

## Stack
PHP 8.1 o más con `mbstring`; PostgreSQL (`pdo_pgsql`) para el registro real. Sin paquetes en ejecución. PHPUnit 10 y PHPStan nivel `max`.

## Arquitectura
- `Exclusion`: la solicitud, inmutable. `pendiente` → `activa` o `rechazada`; `activa` → `revocada`.
- `Gestion`: aplica el paso, lo guarda y deja el evento de auditoría en una transacción.
- `RegistroPdo` y `AuditoriaPdo` (PostgreSQL), con sus versiones en memoria para pruebas.
- `Visibilidad`: dice sí o no, sin decir por qué. `Coincidencias`: compara apellidos solo para revisión humana.
- `Migrador` y `database/migraciones/`: el esquema, con la suma de cada migración.

## Decisiones (no las cambies sin preguntar)
- **No agregues categorías de la persona** (religión, origen, pertenencia a un grupo).
- El motivo y la razón del rechazo son listas cerradas, sin texto libre.
- La respuesta es la misma si la persona no existe o está excluida.
- Una solicitud pendiente no oculta a nadie. El bloqueo temporal existe solo en `url-routing/`.
- La auditoría solo se agrega: la base rechaza editarla o borrarla.
- El módulo no autentica ni autoriza: eso es de quien lo integra.

## Dependencia con `url-routing/`
El sitio tiene las mismas tablas en sus migraciones 016, 017 y 018. Si cambias una columna o un valor permitido aquí, cámbialo allí: `tests/EsquemaDelSitioTest.php` las compara.

## Comandos (desde esta carpeta)
- `composer install`
- `./vendor/bin/phpunit --fail-on-skipped`, con `TEST_PG_DSN`, `TEST_PG_USER` y `TEST_PG_PASSWORD` de una base de prueba (**borra sus tablas**)
- `phpstan analyse`
- `php bin/migrar.php`, con `PE_DSN`, `PE_USER` y `PE_PASSWORD`
