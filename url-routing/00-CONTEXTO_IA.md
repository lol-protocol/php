# Contexto para otra IA: url-routing

Resumen técnico. El detalle vive en `docs/`; los enlaces llevan a él.

## Qué es
Una aplicación PHP que sirve dos sitios (genealogía y POS) según el `Host`. El tipo de recurso se deduce de la **forma** del primer segmento de la URL (largo y dígitos), no de palabras. Esquema: `docs/README_URLS.md`.

## Stack
- PHP 8.1 o más (la CI prueba 8.1 a 8.5; 8.5 es el de Ubuntu 26.04), extensiones `pdo`, `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `ctype`.
- SQLite o PostgreSQL por sitio (`DB_DSN_<SITIO>` en `.env`). Sin framework.
- Dependencias: solo `phpunit/phpunit` (desarrollo). Autoload PSR-4: `App\` en `src/`, `Tests\` en `tests/`.

## Estructura
- `src/Controllers`, `src/Repositories`, `src/Routing`, `src/Support` (por tema: `Datos`, `Dominio`, `Nucleo`, `Operacion`, `Rutas`, `Seguridad`, `Web`).
- `resources/views` y `resources/lang`: datos estáticos. `var/`: datos dinámicos. `config/routes/`: tablas de rutas.
- Las rutas del disco salen de una sola clase: `src/Support/Nucleo/Carpetas.php`.
- Varias clases grandes se reparten en rasgos (`trait`) por responsabilidad (`Privacidad/`, `Retiro/`, `Persona/`, `Rectificacion/`): la clase conserva constantes y estado, y su API pública no cambia.

## Decisiones que no se cambian sin preguntar
- La privacidad pasa por `Support/Privacidad`: ningún SQL lee `personas`, `sucesos` ni `registros` directo, salvo lo listado en `tests/App/Support/PrivacidadSinAtajosTest.php`.
- El código sin uso no se borra: se marca `@deprecated` (por ejemplo `Carpetas::publica()`) o, si la persona lo pide, se mueve a `_Garbage/`, que nada carga.
- Exclusiones (tabla `exclusion`, migraciones 016 a 021, `ExclusionRepository`): una activa oculta a la persona como si fuera privada. Las pide el formulario público `/q/{id}/` (`ExclusionSolicitudController`) y las decide el revisor o el propietario en el panel `/x/` (`ExclusionController`); el revisor es un rol aparte (`REVISOR_TOKEN`) que no entra a `/0/` (`docs/ACCESO.md`).
- Sin correo de contacto: se contacta por los formularios `/s/{id}/` y `/r/{id}/`.
- Plazo de respuesta de 30 días corridos: **provisional**, pendiente de confirmar (ver `CUMPLIMIENTO-LEY-21719.md` en la raíz del repositorio).
- Copias de seguridad de 30 días; sin cifrar por ahora (`docs/DESPLIEGUE.md`, paso 11).

## Comandos
```bash
composer install
./vendor/bin/phpunit                  # con TEST_PG_DSN corre también contra PostgreSQL
phpstan analyse --no-progress         # nivel 8
php bin/migrate.php genealogy --seed  # crea var/genealogy.sqlite con datos de demo
php bin/rutas.php                     # regenera docs/RUTAS.md
```

## Reglas del repositorio
Ver `CLAUDE.md` de la raíz: un PR por carpeta, borradores que cada sesión fusiona cuando estén en verde (solo los suyos), y responder y documentar en español.
