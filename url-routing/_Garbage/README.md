# _Garbage

Código de `url-routing/` que nadie usaba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo. Conserva su
estructura de carpetas: para reactivar algo, se devuelve a la misma ruta fuera de `_Garbage/`.

**No es parte de la aplicación.** Composer carga `App\` solo desde `src/`, PHPUnit solo mira `tests/` y PHPStan solo `src/`,
`public/` y `bin/`: nada de esto se carga, se prueba ni se analiza, así que puede quedar atrás respecto al resto.

| Qué | Archivos | LOC | Por qué estaba sin uso |
|---|---|---|---|
| `PersonaCli` | `src/Support/Operacion/PersonaCli.php` | 266 | La primera versión de `bin/persona.php`. Sus órdenes pasaron a `src/Cli/Persona/`, que es la que recibe los arreglos. |
| `AssetOptimizer` | `src/Support/Operacion/AssetOptimizer.php` y `Assets/` | 262 | Minificar CSS y JS, etiquetas de imagen y versiones de archivo. El sitio sirve un solo `.js` y su CSS va en la página. |
| `Benchmark` | `src/Support/Operacion/Benchmark.php` y `Medicion/` | 133 | Medir el tiempo de un bloque de código. Nadie lo llamaba. |
| `RequestValidator` | `src/Support/Seguridad/RequestValidator.php` | 84 | Validar ids, códigos, correos y URL. Los controladores validan por su cuenta (`ConPeticion`, `FormularioPublico`). |
| `QueryCache` | `src/Support/Datos/QueryCache.php` y `Cache/` | 227 | Caché de consultas con etiquetas. Ya estaba `@deprecated`: solo la llamaba su prueba. |
| Su prueba | `tests/App/Support/QueryCacheTest.php` | 109 | Solo probaba `QueryCache`. |
| `APM` | `src/Support/Operacion/APM.php` y `Apm/` | 270 | Monitoreo de transacciones, errores y métricas, con envío a un colector. Ya estaba `@deprecated`: nadie la llamaba. |
| Su prueba | `tests/App/Support/APMTest.php` | 91 | Solo probaba `APM`. |
| Ocho métodos sueltos | `src/Support/Nucleo/ConfigRetirado.php`, `Dominio/Compra/ConsultaRetirada.php`, `Nucleo/Registro/NivelesRetirados.php`, `Seguridad/AccessPolicy/Retirados.php` y `Seguridad/RateLimiterRetirado.php` | 39 | `Config::getArray()`, `Consulta::estaVacio()`, `Logger::debug()` y `critical()`, `AccessPolicy::marcaDeSesion()`, `sesionValida()` y `renovarRevisor()`, `RateLimiter::sweep()`. Solo las pruebas los llamaban; cada uno es un trait con su método tal como estaba. |
| Sus pruebas | `tests/App/Support/ConfigGetArrayTest.php` | 22 | Las dos pruebas de `getArray()`. Las demás pruebas llaman ahora a lo que esos métodos envolvían (`Recuerdo`, `Revisor`, `Barrido`, `items()`). |
| Su prueba | `tests/App/Support/RequestValidatorTest.php` | 103 | Solo probaba `RequestValidator`. |
| Ajustes del registro | `src/Support/Nucleo/Registro/Ajustes.php` | 28 | `setBatchSize()`, `setFlushInterval()` y `getLogFile()` de `Logger`: nadie los llamaba. |
| `setLocale()` y `getContainer()` | `src/Support/Nucleo/ServiceLocator.php` | 9 | Igual. |
| `isValid()` y `destroy()` | `src/Support/Seguridad/Sesion/Ciclo.php` | 40 | Solo los llamaba su prueba. El vencimiento de la sesión lo decide `AccessPolicy::sesionValida()`. |
| `CUERPO_404` | `src/Support/Seguridad/AccessPolicy.php` | 5 | El 404 se dibuja con `ErrorPage::pagina()`. |
| `error-de-campo.php` | `resources/views/genealogy/_partials/error-de-campo.php` | 4 | Las vistas llaman a `error_de_campo()`. |
| Sus pruebas | `tests/App/Support/RetiradosTest.php` | 26 | Solo probaban `isValid()` y `CUERPO_404`. |

## Lo que se quitó del resto

- `.env.example`: `ASSET_MINIFY=false` y `ASSET_LAZY_LOAD=true`, que solo leía `AssetOptimizer`, y el bloque `APM_*`, que solo leía `APM`.
- `phpstan.neon.dist`: la excepción `property.onlyWritten` de `AssetOptimizer.php`.
- `src/Support/Nucleo/Carpetas.php`: `publica()` (5 LOC) pasó a `_Garbage/src/Support/Nucleo/Carpetas.php`; solo la llamaba `Assets/Versionado.php`.
- `src/Support/Seguridad/Sesion/Ciclo.php`: `start()` ya no guarda `_session_started`, que solo leía `isValid()`.
