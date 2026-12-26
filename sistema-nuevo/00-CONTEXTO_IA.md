# Contexto para otra IA: sistema-nuevo

## Qué es
Backoffice para revisar la actividad de un usuario acción por acción, con alertas, KPIs, notas y filtros guardados.
Idioma del proyecto: español (código, comentarios y documentos), con la interfaz en español e inglés.

## Stack
- **PHP** (la CI corre 8.3, 8.4 y 8.5) sin Composer: backend en `servidor-php/` y scripts de `datos/`.
- **PostgreSQL** (probado en 16): esquema en `datos/esquemas/`.
- **Java** (JDK 21, solo biblioteca estándar): `servicio-estadisticas-java/`, lee `datos/semilla/acciones-planas.csv`.
- **Panel**: HTML/CSS/JS con módulos ES, sin framework, en `interfaz/`.
- Pruebas con scripts propios (`pruebas/marco/`) y Node para JS y e2e (Playwright).

## Arquitectura (puertos: 8000 API, 8081 Java, 8082 panel)
- `servidor-php/publico/index.php` es el front controller; resuelve la ruta con `Api\Rutas` y llama a `Clase::método`.
- Autocargador mínimo `servidor-php/codigo/cargador.php`: `SistemaNuevo\<Módulo>\<Clase>` → `codigo/<Módulo>/<Clase>.php`.
- Módulos: `Api` (rutas, respuestas, `Peticion`, endpoints), `Auth`, `Saneador`, `Datos` (base `Almacen`), `Alertas`, `Estadisticas`, `Notas`.
- Toda ruta exige sesión salvo `login`, `logout` y `session` (tabla en `Api/Rutas.php`); las marcadas `lectura` responden 405 a lo que no sea GET o HEAD.
- Las reglas de alerta extienden `Alertas/ReglaDeAlerta`; los tipos y cuáles están activos se deciden en `Alertas/AlmacenAlertas`.
- El panel llama a la API en el puerto 8000 si se abre en el 8082; si no, en su misma dirección (proxy web).
- `Auth/Proxy.php` cree `X-Forwarded-For`/`-Proto` solo de la propia máquina (IP para el bloqueo de login y cookie `Secure`).
- Los interruptores opcionales (`../interruptores/`) se cargan con `BACKOFFICE_INTERRUPTORES`.
- La API habla con Java por HTTP (`BACKOFFICE_JAVA_URL`, por defecto `http://localhost:8081`).

## Decisiones que no se cambian
- Un solo usuario admin demo, sin roles: es un prototipo.
- El código sin uso se marca `@deprecated`, no se borra.
- No renombrar archivos en masa ni unificar mayúsculas entre proyectos.
- Un PR por carpeta de proyecto, en borrador; quien lo abre lo fusiona con squash cuando todo está en verde (ver `CLAUDE.md` de la raíz).

## Dependencia hermana
`../interruptores/` (opcional) y `../defamatory-content-review/` (filtro de notas, `Notas/FiltroNotas.php`).

## Comandos (desde `sistema-nuevo/`)
- Arrancar todo: `./ejecutar.sh` · regenerar datos (destructivo): `./ejecutar.sh --regenerar`.
- Pruebas PHP: `php pruebas/ejecutar-php.php` · JS: `./pruebas/ejecutar-js.sh`.
- Con PostgreSQL: `php datos/generar-datos-semilla.php && php pruebas/ejecutar-integracion.php`.
- e2e: `./pruebas/ejecutar-e2e.sh` (necesita los servicios de `ejecutar.sh`).
- PHPStan: `phpstan analyse -c phpstan.neon.dist` · manifiesto: `python3 .github/scripts/manifiesto.py sistema-nuevo` (desde la raíz del repo).
