# 📝 Cambios del pulido · cobros-ingresos-funnels

Pasada de revisión del 11-dic-2026 sobre `master` (commit `9f2c3b5`). Antes: 958 pruebas OK, PHPStan nivel 8 sin
errores y `php -l` limpio en todos los archivos. Se encontró **un** error (C1) y se agregaron los cuatro opcionales.

## Hallazgo corregido
- ✅ **C1** · `README.md` (árbol de `src/`) · decía «las cuatro comprobaciones de `bin/estado.php`»; son **cinco**
	(base, migraciones, tasas, respaldos y anonimizados). Una palabra cambiada.

## Archivos nuevos
- ✅ **D1** · `00-LEEME.md` · pasos de Windows al VPS, con los datos que faltan marcados `<COMPLETAR_...>`.
- ✅ **D2** · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, dependencias y comandos, para otra IA.
- ✅ **D3** · `deploy/desplegar-vps.sh` · copia el proyecto al VPS. Sin `--aplicar` solo simula; con él respalda el
	destino (`.tar.gz` comprobado) y copia con `rsync`, sin `--delete`; no toca `.env`, `vendor/` ni `datos/dinamicos/`.
- ✅ **D4** · `02-PENDIENTES.md` · lo que queda, con prioridad.

## Cómo se comprobó
- Script: `bash -n` y `shellcheck -S warning` sin avisos, y probado con `rsync` real contra carpetas temporales:
	sin argumentos simula y no crea nada; `--aplicar` sin `--destino` se niega; la segunda corrida respalda,
	deja intacto un archivo ajeno y el `.env` del servidor, y el respaldo se puede leer.
- Documentos: cada dato (versiones, rutas, comandos, variables) se contrastó con el repositorio.

## Dónde me aparté del prompt, y por qué
- 📍 **`deploy/` y no `despliegue/`**: el proyecto ya tiene `deploy/` (con `cobros.cron`); una segunda carpeta
	sería otra inconsistencia.
- 🔤 **Voseo y no tuteo** en los documentos, como el resto de la documentación del proyecto.
- 📄 **C1 va como cambio de git** y no como archivo completo en el chat: el `README.md` tiene más de mil líneas,
	más que el tope de 250 por respuesta. El archivo completo está en la rama.
- 🔒 **No hay `.env.ejemplo`**: no hay secretos reales en el proyecto, y la configuración va por variables de
	entorno (README, «Configuración»).

## Lo que NO se pudo comprobar
- Ubuntu 26.04 y PHP 8.5: esta sesión corre Ubuntu 24.04 con PHP 8.3.
- Un despliegue en un VPS real (el script solo se probó contra carpetas locales).
- Aparte: `../CLAUDE.md` decía que cobros fija PHPStan 2.3.1, pero `composer.lock` trae 2.4.0. (Resuelto después:
	`CLAUDE.md` ya dice 2.4.0.)

## Revisión y modularización (controladores)
- ♻️ **M1** · `PagosController` (327 → 222 líneas) y `BoletasController` (314 → 232): lo que hacían bajo candado y en transacción pasa a `src/Operaciones/` (`RegistroDePago`, `EdicionDePago`, `AnulacionDePago`, `EdicionDeBoleta`, `AnulacionDeBoleta`). Mismo orden de candados (pago y luego boleta) y mismos mensajes.
- ♻️ **M2** · `ClientesController` (322 → 254): la cadena de validación del alta pasa a `Dominio/ReglasDeCliente::errorDelAlta()`, una función pura; ahí también viven las constantes y los chequeos de género, segmento, idioma y fecha de nacimiento (antes estáticos del controlador). `ClientesControllerTest` pasa a `ReglasDeClienteTest` y gana siete pruebas del alta.

## Segunda pasada del pulido (17-dic-2026)
Sobre `master` con la suite completa (unas 1000 pruebas) y PHPStan sin errores. Seis hallazgos, todos aplicados:
- ✅ **C1** · `deploy/desplegar-vps.sh` · el `.tar.gz` de respaldo previo traía el `.env` y los volcados de la base y
	quedaba en `644` dentro de una carpeta `755` (legible por otros usuarios del VPS). Ahora la carpeta es `700`,
	el tar `600`, y no incluye `datos/dinamicos/respaldos` (ya tienen su rotación).
- ✅ **C2** · `deploy/desplegar-vps.sh` y `00-LEEME.md` · el script excluía `/respaldos` (la ruta anterior a mover los respaldos
	a `datos/dinamicos/`) y copiaba al VPS los volcados de desarrollo; ahora excluye `/datos/dinamicos`. El LÉEME empaqueta
	con `tar` excluyendo `vendor/`, `.env` y los volcados, en vez de `scp -r`.
- ✅ **C3** · `02-PENDIENTES.md` · el ítem de `pendientesDePurga()` decía que no tenía llamadores; lo llama `EstadoDelSistema`.
- ✅ **C4** · `02-PENDIENTES.md` · el número de pruebas (ya no se cita uno que envejece) y los pendientes que faltaban.
- ✅ **C5** · `00-CONTEXTO_IA.md` · la arquitectura nombra las carpetas de `src/` por tema y `datos/`.
- ✅ **C6** · `00-LEEME.md` · dónde va la clave de la base (la app también lee un `.env`).
- 🧪 `tests/Unit/DespliegueTest.php` prueba el script con `rsync` real contra carpetas temporales (permisos del respaldo,
	qué trae, qué no se copia); se omite si falta `rsync`.

## Tercera pasada y modularización de esta sesión (17-dic-2026)
- ✅ **C1** · `docs/DESPLIEGUE.md`, `00-LEEME.md`, `docs/RESPALDOS-A-DISCO-EXTERNO.md`, `docs/DECISIONES-DE-DATOS-PERSONALES.md` y
	`02-PENDIENTES.md` · decían que la migración `022` (y en un sitio la `024`) borra o mueve datos personales. Solo la `021` borra
	datos (las fechas de nacimiento); la `022`, la `023` y la `024` solo agregan tablas y columnas.
- ✅ **C2** · `02-PENDIENTES.md` · la lista de archivos largos por partir, al día.
- ♻️ **M3** · `src/` agrupado por tema (`Nucleo`, `Http`, `Vista`, `Dominio`, `Consulta`) y los datos separados en `datos/estaticos/` y
	`datos/dinamicos/`.
- ♻️ **M4** · partidos sin cambiar lo que hacen: `bin/recrear_con_datos_de_ejemplo.php` (datos fijos y `src/Desarrollo/`),
	`RespaldoDeLaBase` (`ClienteDePostgres` y `CarpetaDeRespaldos`), `ActualizadorDeTasas` (`MonedasReemplazadas` y `ReexpresionDeTasas`),
	`FunnelRepository` (`IngresosPorCanal` y `CohortesDeConversion`), `Config` (`ArchivoDeEntorno` y `UrlDeLaBase`) y
	`AnonimizacionRepository` (`AuditoriaAnonimizada`). Y menos repetición: `Config::credencialesDeLaBase()`,
	`EnvioUnico::redirigirSiYaSeUso()`, `_celdas_de_boleta.php`, `_celdas_de_pago.php` y `tarjeta_kpi()`.

## Segunda pasada (18-dic-2026)
- ✅ **C1** · `composer.json`, `README.md`, `docs/DESPLIEGUE.md`, `deploy/desplegar-vps.sh` · el código usa `mb_*` y
	`ctype_*`, pero solo se declaraban `pdo` y `pdo_pgsql`. Ahora `composer.json` exige también `ext-mbstring` y
	`ext-ctype`, y el README, el despliegue y el script lo dicen (con un `php -m` para comprobarlo).
- ✅ **C2** · `.env.ejemplo` · plantilla del `.env` con `<<COMPLETAR_...>>` en vez de claves; enlazada desde el README.
- ✅ **C3** · `README.md` · aclara que `cobros_app_dev` es solo clave de desarrollo local.
- ➖ **C4** · no es de código: ya está en `02-PENDIENTES.md`.

## Tercera pasada (18-dic-2026): archivos de más de 100 líneas
- ♻️ `ClientesController` (254 → 110): el alta pasa a `Operaciones/AltaDeCliente`, la corrección de rango a
	`Operaciones/CorreccionDeRango`, y las pantallas de anonimizar, deshacer y corregir rango a
	`CorreccionesDeClienteController` (106). Las rutas de `public/index.php` apuntan al controlador nuevo; las URL no cambian.

## Cuarta pasada (18-dic-2026): archivos de más de 100 líneas
- ♻️ `IngresosYCobrosRepository` (240 → 128): la cartera abierta (`saldosAbiertosSql`, `carteraPorAntiguedad`,
	`tramoDeAntiguedad` y los tramos) pasa a `CarteraAbierta`. Mismas consultas y mismas cifras; cambian los nombres
	de clase en los controladores, la vista de cobranza y las pruebas.

## Quinta pasada (19-dic-2026)
- ✅ `00-LEEME.md` · decía «un VPS con Ubuntu»; `vps-setup/` solo admite la 24.04 y se niega en la 26.04 (#1097).
- ✅ `02-PENDIENTES.md` · el pendiente sobre `pendientesDePurga()` ya estaba hecho (el script de purga ya dice cuántos
	purgó, y la función tiene llamador en la app); pasa a «Ya resuelto» y el CSV de notas de crédito queda como el 7.
- 🔎 Sin hallazgos de código: 1012 pruebas y PHPStan en PHP 8.3 y 8.5. Sin probar: Ubuntu 26.04 completo y un VPS real.
- ✨ **CSV de notas de crédito** (`?page=notas-csv`): `CsvDeNotasDeCredito`, `NotasCreditoController::exportar()` y el enlace
	«Exportar CSV» de la pantalla. Baja todas las notas del estado elegido, en el mismo orden que la pantalla (la consulta se
	arma una vez en `NotaCreditoRepository::consultaDelListado()`); el monto va como número con los decimales de su moneda y un
	motivo que empiece con `=` no se ejecuta como fórmula. Una prueba de más (1013).

## Partir la prueba más larga (19-dic-2026)
- ♻️ `tests/Http/AltasEdicionesYAnulacionesTest.php` (1.206 líneas, 33 pruebas) se parte por tema en cinco clases: `AltasEnviosRepetidosTest`, `AltasMontosTest`, `AltasClientesTest`, `AltasPagosYBoletasTest` y `AltasAuditoriaYConfirmacionesTest`. Lo que compartían (el cliente 1 del seed y las boletas y pagos de prueba que se borran al terminar) va a `AltasTestCase`, que extiende `HttpTestCase`.
- 🧪 Las mismas 1012 pruebas y las mismas 33 de este archivo antes y después; PHPStan sin errores.

## Partir ActualizadorDeTasasTest
- ♻️ `tests/Integration/ActualizadorDeTasasTest.php` (599 líneas, 34 pruebas) se parte por tema en tres clases: `ActualizadorDeTasasTest` (la actualización en sí), `ActualizadorDeTasasFilasDeEjemploTest` (volver a expresar lo grabado con la tasa de ejemplo, migración 011) y `ActualizadorDeTasasReemplazadasTest` (monedas reemplazadas, migración 016). Lo que compartían va a `ActualizadorDeTasasTestCase`, que extiende `IntegracionTestCase`.
- 🧪 Las mismas 34 pruebas del archivo antes y después; 1013 en toda la suite y PHPStan sin errores.

## Partir TasaDelDiaTest
- ♻️ `tests/Integration/TasaDelDiaTest.php` (394 líneas, 17 pruebas) se parte por tema en cuatro clases: `TasaDelDiaTest` (la tasa que graba cada fila), `TasaDelDiaIngresosYCarteraTest`, `TasaDelDiaNotasDeCreditoTest` y `TasaDelDiaEsquemaTest`. Lo que compartían (la moneda sin movimientos, el cliente de prueba y los ayudantes) va a `TasaDelDiaTestCase`, que extiende `IntegracionTestCase`.
- 🧪 Las mismas 17 pruebas del archivo antes y después; 1013 en toda la suite y PHPStan sin errores.

## Séptima pasada (21-dic-2026): archivos de más de 100 líneas
- ♻️ `ActualizadorDeTasas` (233 → 145): la comprobación de la fuente (cobertura y antigüedad) pasa a
	`ComprobacionDeLaFuente`, la comparación de cada tasa con la actual y su rango a `TasaPropuesta`, y el texto de la
	auditoría a `AuditoriaDeTasas`. Mismas reglas, mismos mensajes y misma transacción; `CAMBIO_MAXIMO` se queda donde
	estaba.

## Partir funciones_de_vista.php
- ♻️ `src/Vista/funciones_de_vista.php` (205 líneas, 15 funciones) se parte por tema: se queda con `e()`, `tarjeta_kpi()` y `etiqueta_de_mes()`; el resto pasa a `src/Vista/funciones/` (`dinero.php`, `variaciones.php`, `enlaces.php` y `graficos.php`). Las funciones se movieron tal cual; composer carga los cinco archivos (`autoload.files`).
- 🧪 `EscapadoDeLasVistasTest` y `TextoVisibleTest` ahora también miran `src/Vista/funciones/`; sin eso, un `htmlspecialchars()` en un archivo nuevo no lo vería ninguna guarda. El HTML de 18 pantallas es igual antes y después.

## Octava pasada (21-dic-2026): archivos de más de 100 líneas
- ♻️ `AnonimizacionRepository` (211 → 136): deshacer la anonimización y saber hasta cuándo se puede (`deshacer`, `deshacibleHasta`) pasa a
	`RestauracionDeCliente`, y borrar los originales vencidos y contarlos (`purgarVencidos`, `pendientesDePurga`) a
	`PurgaDeAnonimizados`. Se queda anonimizar, anotarlo y `deshacerYAuditar`. Mismas consultas y la misma transacción; cambian los
	llamadores (`ClientesController`, `EstadoDelSistema`, `bin/purgar_anonimizados.php`) y la prueba.

## BoletasController cede el alta de boletas
- ♻️ `BoletasController` (208 → 186 líneas): lo que hacía `nueva()` al recibir el formulario (validar token, cliente y campos, y crear la boleta con su auditoría una sola vez por formulario) pasa a `Operaciones/AltaDeBoleta`, con la misma forma que `AltaDeCliente` y `RegistroDePago`: devuelve la redirección o el mensaje del formulario.
- 🧪 Dos pruebas nuevas en `AltasEnviosRepetidosTest`: el alta de una boleta sin token de envío, y con un cliente que no existe. Antes saltarse cualquiera de esas dos comprobaciones no hacía fallar nada. 1015 pruebas en toda la suite y PHPStan sin errores.

## Octava pasada (21-dic-2026): archivos de más de 100 líneas
- ♻️ `NotaCreditoRepository` (238 → 174): el listado de la pantalla y su exportación pasan a `ListadoDeNotas` (88), que arma la
	consulta una sola vez para los dos. Mismas consultas y mismas cifras; cambian los nombres de clase en `NotasCreditoController` y
	las pruebas.

## Partir RespaldoDeLaBaseTest
- ♻️ `tests/Integration/RespaldoDeLaBaseTest.php` (390 líneas, 19 pruebas) se parte por tema en tres clases: `RespaldoDeLaBaseTest` (hacer el respaldo y sus rechazos), `RespaldoRetencionTest` (qué se borra, qué no y el aviso de un respaldo muy chico) y `RespaldoComandoTest` (`bin/respaldar.php` en otro proceso). Lo que compartían (la carpeta temporal, la conexión y los ayudantes) va a `RespaldoTestCase`.
- 🧪 Las mismas 19 pruebas del archivo antes y después; 1015 en toda la suite y PHPStan sin errores.

## PagosController cede las correcciones de un pago (22-dic-2026)
- ♻️ `PagosController` (199 → 118): `editar()` y `anular()` pasan tal cual a `CorreccionesDePagoController` (96), como ya
	hizo `ClientesController`. Las rutas de `public/index.php` apuntan al controlador nuevo; las URL no cambian.

## Novena pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `FiltroDePeriodo` (196 → 142): la aritmética de fechas (`rango`, `restarMeses`, `rangoAnterior`, `rangoAnioAnterior`) pasa a
	`RangosDeFechas`, que no lee la URL. `FiltroDePeriodo` se queda con lo que se pide por URL (meses, Desde/Hasta, avisos y
	`rangoActivo`). Mismas cuentas; cambian `DashboardController` y `FiltroDePeriodoTest`.

## Décima pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `FunnelRepository` (194 → 108): las tablas de conversión por dimensión (`porCanal`, `porPais`, `porGenero`, `porRangoEdad`, la fila
	«Otros», `ETAPAS_SQL` y `PAISES_EN_LA_TABLA`) pasan a `ConversionPorDimension`. El resumen, la serie mensual, el tiempo promedio y
	el recorrido de un cliente se quedan, y `resumenEtapas` sigue contando con las mismas columnas (`ConversionPorDimension::ETAPAS_SQL`).
	Mismas consultas; cambian `FunnelController` y tres pruebas.

## Undécima pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `AuditoriaRepository` (188 → 63): el historial paginado por cursor (`pagina`, `cursorDe` y la lectura del cursor) pasa a
	`HistorialDeAuditoria`. `AuditoriaRepository` se queda con escribir (`auditar` y `registrar`), que es lo que usan todos los
	flujos. Mismas consultas; cambian `AuditoriaController` y las pruebas.

## Duodécima pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `EstadoDelSistema` (188 → 124): la fila de tasas pasa a `Estado/ComprobacionDeTasas` y la de respaldos (con
	`HORAS_MAXIMAS_SIN_RESPALDO`) a `Estado/ComprobacionDeRespaldos`. `EstadoDelSistema` se queda con la base, las migraciones, los
	anonimizados, `comprobar()`, `todoEnOrden()` y `hace()`. Mismos textos y mismas condiciones; las pruebas no cambian porque solo usan
	la API de `EstadoDelSistema`.

## Decimotercera pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `ClienteRepository` (172 → 153): la lista plana de clientes para los desplegables de alta, el aviso de que el tope deja a alguien
	afuera y los idiomas en uso pasan a `SelectoresDeCliente` (66). `ClienteRepository` conserva `paraSelector()`, `idiomasEnUso()`,
	`superaElLimiteDelSelector()` y `LIMITE_SELECTOR`, delegando; mismas consultas y ninguna llamada cambia.

## Decimocuarta pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `FlujoDeCajaRepository` (182 → 134): la consulta del atraso habitual de cada cliente (con `BOLETAS_MINIMAS_DE_HISTORIAL`) pasa a
	`AtrasoHabitual`, y completar las cubetas (siempre todas y en orden, una sin boletas en cero) a `ArmadoDeCubetas`. Se queda la consulta
	principal, los supuestos, los horizontes y `totales()`, que usan las pantallas. La misma SQL y las mismas cifras; solo cambia el nombre
	de una constante en el README.

## Decimocuarta pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `RespaldoDeLaBase` (167 → 157): cómo se escribe el peso de un respaldo y el aviso de «pesa menos de la mitad del anterior» pasan a
	`TamanoDeRespaldo` (44). `RespaldoDeLaBase` conserva `tamanio()` y `FRACCION_MINIMA`, delegando; mismo texto del aviso. Prueba nueva
	de los límites de unidad y del umbral (`TamanoDeRespaldoTest`).

## Partir ComprobadorDeAccesoTest
- ♻️ `tests/Unit/ComprobadorDeAccesoTest.php` (346 líneas, 18 pruebas) se parte por tema en tres clases: `ComprobadorDeAccesoTest` (con una función que contesta, sin red), `ComprobadorDeAccesoPorHttpTest` (contra un panel de verdad) y `ComprobadorDeAccesoComandoTest` (`bin/comprobar_acceso.php` en otro proceso). El `php -S` de prueba y su router van a `PanelDePruebaTestCase`, que solo usan las dos últimas: las pruebas sin red ya no levantan un servidor.
- 🧪 Las mismas 18 pruebas del archivo antes y después; 1032 en toda la suite y PHPStan sin errores.

## Decimosexta pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `NotaCreditoRepository` (174 → 123): lo que las notas aportan a los reportes (`pendientes()`, `totalEnRangoUsd()` y `porMesUsd()`,
	con el trait `ConsultasEnRango`) pasa a `DevolucionesEnReportes`. `NotaCreditoRepository` conserva emitir, leer y registrar la
	devolución. Mismas consultas; cambian `DashboardController`, `PagosController`, `NotasCreditoController`, `IngresosYCobrosRepository`
	y las pruebas.

## Decimoséptima pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `BoletasController` (182 → 119): editar y anular una boleta que ya existe pasan a `CorreccionesDeBoletaController` (78), como se hizo con
	los pagos y los clientes. `BoletasController` conserva la lista, su CSV y el alta. Las rutas (`boleta-editar`, `boleta-anular`) no
	cambian; solo `public/index.php` apunta al controlador nuevo.

## Decimoctava pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `Paginacion` (161 → 112): el recorrido de una consulta entera con un cursor de PostgreSQL (el lote de mil filas, el contador de cursores
	y el cierre del cursor) pasa a `RecorridoDeFilas` (81). `Paginacion::recorrer()` se queda y delega, así que las 18 llamadas de las
	exportaciones no cambian; la página, el offset, `acotar()` y `consultar()` siguen en `Paginacion`.

## Decimosexta pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `PagoRepository` (157 → 121): el listado de la pantalla de Pagos, su exportación y la consulta que comparten (`listado`, `exportar`,
	`consultaDelListado`) pasan a `ListadoDePagos` (83), como ya hicieron `ListadoDeBoletas` y `ListadoDeNotas`. `PagoRepository` conserva
	`listado()` y `exportar()`, delegando; se queda con guardar, bloquear, leer, editar y el historial de un cliente. Mismas consultas.

## Pruebas del recorrido con cursor (22-dic-2026)
- 🧪 `PaginacionRecorrerTest` (+4 pruebas): el lote por FETCH (el pedido y el de 1000 por defecto), el cierre del cursor cuando la transacción es de
	afuera y dos recorridos a la vez sin pisarse. Cubren lo que dejaba sin vigilar la separación en `RecorridoDeFilas`: sin ellas, cambiar
	el lote, quitar el `CLOSE` o repetir el nombre del cursor no hacía fallar nada.

## Decimonovena pasada (22-dic-2026): archivos de más de 100 líneas
- ♻️ `ComprobadorDeAcceso` (153 → 110): validar la dirección (`normalizar`) pasa a `DireccionDelPanel` (37) y el GET sin credenciales
	(`pedirPorHttp`) a `PedidoSinCredenciales` (52). `ComprobadorDeAcceso` conserva `normalizar()` y `pedirPorHttp()`, delegando, y se
	queda con las rutas, los veredictos y el resultado; `bin/comprobar_acceso.php` y las pruebas no cambian.

## Decimonovena pasada (23-dic-2026): archivos de más de 100 líneas
- ♻️ `HistorialDeTasasController` (142 → 80): el CSV de las tasas (el nombre del archivo, los encabezados y las filas del resumen y del
	historial, con sus celdas numéricas) pasa a `Exportaciones/CsvDeTasas` (77), como los demás CSV. El controlador queda con leer los
	filtros y llamar a `Descarga::csv`. Mismos encabezados, mismos nombres de archivo y mismas cifras.

## Vigésima pasada (23-dic-2026): archivos de más de 100 líneas
- ♻️ `Database` (154 → 105): correr una operación en una transacción, o en un `SAVEPOINT` si ya hay una abierta (`transaccion`,
	`conSavepoint` y el contador de savepoints), pasa a `Transaccion` (75). `Database::transaccion()` se queda y delega con la conexión
	compartida, así que las 42 llamadas no cambian; la conexión, la zona horaria y el reintento de la persistente siguen en `Database`.
	Prueba nueva `TransaccionTest` (7 casos): quién abre y cierra la transacción, el relanzado de la misma excepción, el anidado con
	`SAVEPOINT` (se libera al terminar bien y al fallar) y el nombre de cada savepoint.

## Vigesimoprimera pasada (23-dic-2026): archivos de más de 100 líneas
- ♻️ `CobranzaRepository` (151 → 99): el listado por cliente, su exportación y la consulta que comparten (`listado`, `exportar`,
	`consultaDelListado`, `porClienteSql`) pasan a `ListadoDeCobranza` (102), como ya hicieron los de boletas, notas y pagos.
	`CobranzaRepository` conserva `listado()` y `exportar()`, delegando, y se queda con `ALCANCES`, `ORDENES`, `resumen()` y la
	función obsoleta `opcionPedida()`. Mismas consultas.
	Dos pruebas nuevas en `CobranzaRepositoryTest`: el desempate por cliente cuando dos clientes empatan, y que la página pedida llegue a la
	consulta (y que `exportar()` traiga todas las filas, no solo una página).

## Los comandos no corren con argumentos que no entienden (22-dic-2026)
- 🐛 `migrar`, `purgar_anonimizados` y `recrear_con_datos_de_ejemplo` ignoraban cualquier argumento: `--ayuda`, `--simular` o una
	errata migraban, purgaban o borraban la base igual. `actualizar_tasas` ignoraba `--archivo=` vacío y bajaba de la red.
	Ahora los cuatro leen con `Nucleo/Argumentos`: ayuda con `--ayuda` y, ante lo desconocido, terminan con 2 sin hacer nada.

## Arreglos y limpieza (23-dic-2026)
- 🐛 El tablero daba error 500 con un periodo de varios siglos o del año 1: `RangosDeFechas` topa en `0001-01-01` los periodos de
	comparación.
- 🐛 El navegador no dejaba escribir milésimas (`1.505` dinares) en el alta de una boleta ni en la de un pago: `campo_monto()`.
- ♻️ La regla «qué es un id» queda en `Validacion::idDesdeTexto()`, y `anonimizar`, `estado` y `respaldar` leen sus argumentos con
	`Nucleo/Argumentos`. `RespaldoDeLaBase::tamanio()` queda `@deprecated`.
- 📝 README: decimales y monto mínimo de los formularios al día.

## El despliegue no deja que las carpetas se pisen (23-dic-2026)
- 🐛 `deploy/desplegar-vps.sh` copiaba el proyecto dentro de sí mismo si `--destino` estaba dentro del origen, y aceptaba
	`--respaldos` dentro del destino: el `.tar.gz`, que trae el `.env`, quedaba en la carpeta desplegada. Ahora se niega en
	ambos casos y con los respaldos dentro del origen, antes de escribir nada.

## DATABASE_URL con IPv6 o con un socket local (23-dic-2026)
- 🐛 `postgresql://u:c@[::1]/base` y `postgresql://u:c@%2Fvar%2Frun%2Fpostgresql/base` fallaban con «could not translate host
	name»: `UrlDeLaBase` entrega ahora el host sin corchetes y decodificado.

## Dos errores 500 más (23-dic-2026)
- 🐛 Una fecha del año 0000 (`?desde=0000-01-01`, o en un formulario) daba 500: PHP la acepta y PostgreSQL no.
  `Validacion::fechaEsValida()` la rechaza.
- 🐛 Cargar una boleta o un pago a un cliente anonimizado (entrando con `?cliente_id=`) daba 500 al guardar: el trigger de la
  base lo rechazaba. Ahora el formulario vuelve con el mensaje, el desplegable no lo ofrece y no cuenta para el aviso de «hay
  más clientes de los que se muestran».

## Menos repetición en las vistas (23-dic-2026)
- ♻️ Los desplegables salen de `opciones()` (y `opciones_de_clientes()`), y el enlace «Exportar CSV» de `enlace_csv()`. El HTML no cambia.

## Una boleta no puede nacer pagada (23-dic-2026)
- 🐛 Se admitía una boleta de `0,01` o menos (en dinares, desde `0,001`), que por la regla del centavo quedaba «pagada» sin
  ningún pago. Ahora tiene que ser mayor que `0,01`, en el servidor y en el `min` del formulario. Decisión de la persona.

## Montos grandes y boleta negativa (23-dic-2026)
- 🐛 Un monto de 15 cifras se escribía en la base con 14: `123456789012.345` se guardaba como `123456789012.35` sin avisar, y
  el máximo (`999999999999.999`) daba 500. `Dinero::paraLaBase()` manda los montos como texto con sus tres decimales.
- 🐛 Un `boleta_id` negativo en el alta de un pago daba 500 (clave foránea). Ahora responde «La boleta elegida no es válida».

## Variables de entorno documentadas (23-dic-2026)
- 📝 La tabla del README no traía `RESPALDOS_CARPETA`, y `.env.ejemplo` omitía `DB_PERSISTENT`, `APP_TIMEZONE`, `TASAS_URL`
  y `TASAS_FUENTE`. Una prueba compara ahora los dos con `ArchivoDeEntorno::VARIABLES`.

## Barrido de errores, nombres y repeticiones (23-dic-2026)
- 🐛 Deshacer una anonimización contaba cualquier error de la base como «el email original ya lo usa otro cliente». Ahora solo un valor
	repetido da ese aviso; lo demás es un error 500 y queda en el log.
- 🐛 Un email repetido se reconocía buscando «unique» en el mensaje de PostgreSQL, que cambia con el idioma del servidor. Ahora se mira el
	código `23505`, en un solo lugar: `Database::esValorRepetido()`.
- 🐛 Si la base rechaza el alta de un cliente, queda en el log el código del error (sin el mensaje, que trae datos del cliente).
- ♻️ Menos repetición: `Paginacion::consultarArmada()` y `recorrerArmada()` (los cuatro `ListadoDe…`), `Http/PedidoHttp` (`DescargaDeTasas`
	y `PedidoSinCredenciales`), `totalesPorMes()` en `ConsultasEnRango`, una sola rama en `HistorialDeAuditoria::pagina()`,
	`clienteCorregible()` y `suBoletaEstaAnulada()` en los controladores de correcciones, y `porcentaje()`, `porcentaje_de()`,
	`cambio_de_tasa()` y `cotizacion_de_tasa()` en las vistas.
- 🏷️ Nombres: los cuatro `ListadoDe…` usan `pagina()` y `exportar()` (antes también `listado()`, `todas()` y `todos()`); `$amount`, `$row` y
	`$rows` pasan a `$monto`, `$fila` y `$filas`.

## La devolución de una nota pasa a Operaciones (23-dic-2026)
- ♻️ `NotasCreditoController` (125 → 93): registrar la devolución y auditarla pasa a `Operaciones/DevolucionDeNota`, como las demás
	escrituras. La nota se vuelve a leer dentro de la transacción: si el cliente se anonimizó mientras el formulario se enviaba, la
	auditoría no lleva su nombre.
- 🧪 Dos devoluciones simultáneas de la misma nota se auditan una sola vez (`ConcurrenciaTest`), y la operación tiene sus pruebas.


## ClienteRepository cede la corrección del rango de edad (23-dic-2026)
- ♻️ `ClienteRepository` (153 → 129): la corrección a mano del rango de edad (`corregirRango()`, un UPDATE con el candado de la fila) pasa a
	`RangoDeEdadDeCliente::corregir()` (43). `ClienteRepository` conserva leer, buscar y el alta, y sigue delegando en
	`SelectoresDeCliente` para los desplegables. Misma consulta y mismas respuestas; cambian `CorreccionDeRango` y su prueba.

## Repositories agrupado por entidad (23-dic-2026)
- 🗂️ Las 31 clases sueltas de `src/Repositories/` pasan a nueve carpetas: `Boletas/`, `Pagos/`, `Notas/`, `Clientes/`, `Cartera/`,
	`Funnel/`, `Reportes/`, `Catalogos/` y `Auditoria/`. En la raíz quedan los traits `Anulable` y `ConsultasEnRango`. Cambian los
	namespaces y los `use`; ninguna clase cambia de nombre ni de contenido.
- 🧪 `TextoVisibleTest` y `ReadmeNombraLoQueHayTest` miran también las carpetas nuevas, y otra prueba exige que el README nombre cada clase
	bajo la suya.

## Referencias que quedaron viejas (23-dic-2026)
- 🐛 `bin/pagos_futuros.php` era el único comando que ignoraba `--ayuda` y los argumentos mal escritos.
- 📝 El comando de `02-PENDIENTES.md` no veía `src/Repositories/*/`; `00-CONTEXTO_IA.md` decía que fusionar lo decide la
  persona y le faltaban operaciones; el árbol del README repetía `Anulable` y `NotaCreditoRepository`.

## La guía del primer despliegue (23-dic-2026)
- 🐛 C1 · `00-LEEME.md` · faltaban crear la base y su usuario y el `.env`: pasos 6 y 7 nuevos (la comprobación del acceso
  pasa a ser el paso 9).
- 🐛 C2 · `00-LEEME.md` · mandaba respaldar antes de migrar, y en una base nueva `respaldar.php` termina con error.
- 🐛 C3 · `deploy/desplegar-vps.sh` · los pasos que imprime al terminar aclaran lo mismo.
- 📝 C4 · `README.md` · «Requisitos» nombra `mbstring`, `ctype` y el cliente `pg_dump`.


## Vigesimoprimera pasada (24-dic-2026): documentación fuera del código
- 📝 `ReglasDePago` (138 → 94): el porqué de cada regla (por qué un pago de una boleta anulada queda congelado, por qué el saldo se compara en
	milésimas, por qué al editar se suma el monto viejo) pasa a `docs/REGLAS-DE-PAGO.md`, con el texto original completo. En el código queda
	un resumen de una línea por método y la ruta al documento. El código no cambia.

## Documentación de `Dinero` fuera del código (24-dic-2026)
- 📝 `Dinero` (115 → 77): el porqué de cada regla de montos (el centavo que cuenta como cero, por qué `deTexto()` rechaza la coma y los tres
	decimales justos, por qué se compara en milésimas, por qué `paraLaBase()` escribe el texto) pasa a `docs/DINERO.md`, con el texto
	original completo. En el código queda un resumen por método; el `@deprecated` de `centavos()` se queda donde estaba. El código no cambia.

## Repositorios sin código repetido (24-dic-2026)
- ♻️ Trait nuevo `Consultas` (`src/Repositories/Consultas.php`): la conexión y `ejecutar()`, `filas()`, `fila()` y `valor()`. Lo usan 28
	repositorios, que abrían la conexión con el mismo constructor y escribían a mano `prepare()` + `execute()` + `fetch*()`. El SQL sigue
	entero en cada uno. Las consultas que necesitan un parámetro con tipo o repiten la misma sentencia siguen usando `$this->db`.
- ♻️ `bloquear()` (el `SELECT … FOR UPDATE`) era igual en `BoletaRepository` y `PagoRepository`: pasa a `Anulable`, que ya sabía la tabla.
- ♻️ `Validacion::errorDeCamposYMonto()`: el chequeo de campos vacíos y decimales de la moneda, igual en `ReglasDeBoleta` y `ReglasDePago`.
- 🧪 `ConsultasTest`: qué devuelve cada forma de leer con filas, sin ninguna, con un cero y con un `NULL`.
- ✋ No se juntaron los controladores ni las operaciones de boletas y pagos: se parecen, pero cada uno valida cosas distintas bajo candado.

## Documentación de `Database` fuera del código (24-dic-2026)
- 📝 `Database` (114 → 79): el porqué de la conexión persistente (lo que cuesta abrirla, cuándo se apaga con `DB_PERSISTENT=0`), del reintento cuando la
	guardada estaba muerta y de fijar la zona horaria de PHP y de Postgres desde el mismo valor pasa a `docs/CONEXION-A-LA-BASE.md`, con el
	texto original completo. En el código queda un resumen por método. El código no cambia.

## Pulido: el primer despliegue sin root (24-dic-2026)
Todo en las instrucciones; el código no cambia. Se comprobó siguiéndolas con un usuario sin privilegios para la app.
- ✅ **C1** · `docs/DESPLIEGUE.md`, `deploy/cobros.cron` · `/var/backups/cobros` se crea antes, a nombre del usuario de la app: sin eso el respaldo de
	cada noche fallaba.
- ✅ **C2** · `00-LEEME.md` · el despliegue va con `sudo` y después se asigna el dueño de los archivos: sin eso daba «Permission denied».
- ✅ **C3** · `00-LEEME.md` · paso nuevo con lo que hay que instalar en Ubuntu 24.04, y el socket de PHP-FPM que usa ese paquete.
- ✅ **C4** · `docs/DESPLIEGUE.md` · `10_C-deploy-app.sh` ya instala las dependencias en la subcarpeta del proyecto.
- ✅ **C5** · `docs/DESPLIEGUE.md`, `deploy/cobros.cron` · el `.env` es la forma principal de dar las variables, también a los crons.

## El dueño de lo desplegado, la auditoría de una anulación y el README (24-dic-2026)
- 🐛 `deploy/desplegar-vps.sh` · opción nueva `--dueno=USUARIO`: lo copiado queda a nombre del usuario de la app, también en cada despliegue
	posterior; reemplaza al `chown -R` del `00-LEEME.md`. Sin ella hace lo de antes y, si corre con `sudo`, avisa. Dos pruebas en `DespliegueTest`.
- 🐛 `AnulacionDePago` · relee el pago con el candado. Si alguien lo editaba mientras otra persona lo anulaba, la auditoría anotaba el monto
	viejo. Prueba nueva: `AnulacionDePagoTest`.
- 🐛 `README.md` · decía que las migraciones nunca borran datos; la `021` borra las fechas de nacimiento.
- 📝 `README.md` · el ejemplo de nginx usa el socket de PHP-FPM de Ubuntu 24.04 en vez del puerto 9000, y nueve clases nombradas con el
	namespace de antes llevan el actual.
- 📝 `00-CONTEXTO_IA.md` · nombra el trait `Consultas`.

## Documentación de `CarteraAbierta` fuera del código (24-dic-2026)
- 📝 `CarteraAbierta` (129 → 90): el porqué de la cartera (por qué `saldosAbiertosSql()` es la única definición, por qué se suma en SQL —668 ms y
	58 MB antes—, por qué una boleta que vence hoy está al día) pasa a `docs/CARTERA-ABIERTA.md`, con el texto original completo. En el código queda
	un resumen por método; las anotaciones de tipos se quedan. El código no cambia.
- `Validacion` no baja de 100 líneas moviendo solo documentación: con todos los comentarios fuera ya tiene 101. Para partirla hace falta separar
	responsabilidades (montos, textos, fechas), no mover comentarios.

## Documentación de `HistorialDeTasasRepository` fuera del código (24-dic-2026)
- 📝 `HistorialDeTasasRepository` (130 → 96): el porqué del historial de tasas (tasas de ejemplo que no se comparan, por qué el resumen mide hasta
	la última cotización de cada moneda y no hasta hoy, por qué se pagina con `LIMIT`/`OFFSET`) pasa a `docs/HISTORIAL-DE-TASAS.md`, con el texto
	original completo. En el código queda un resumen donde hace falta; las anotaciones de tipos (`@return`) se quedan. El código no cambia.

## Datos cruzados y cifras engañosas (24-dic-2026)
- 🐛 El CSV del resumen de tasas tenía cruzados los títulos «Cotización» y «Cambio en 30 días (%)».
- 🐛 Lo cobrado y devuelto entero en un período dejaba un resto de la coma flotante: se veía «-$0.00», podía marcar el mes en negativo y,
	como base de comparación, daba variaciones de miles de millones por ciento. Ahora da cero.
- 🐛 El tablero comparaba la tasa de cobranza con períodos sin nada facturado («+84.5 pp»). Dice «Sin datos para comparar», como las demás.
- 🐛 Cobranza ofrecía escribir y registrar un pago a clientes anonimizados, que no lo admiten.
- 🐛 El CSV de cobranza traía días negativos si nada había vencido; es `0`.
- 🔒 Los correos de ejemplo usaban dominios reales (`gmail.com`) y Cobranza los enlaza con `mailto:`: pasan a `.example`.
- 📝 Auditoría muestra en palabras las anonimizaciones, «$1,000.0K» se ve «$1.0M», «1 boleta abierta», y el plazo para deshacer del
	aviso sale de `AnonimizacionRepository::PLAZO_DIAS`.

## Documentación de `ListadoDeBoletas` fuera del código (24-dic-2026)
- 📝 `ListadoDeBoletas` (110 → 87): el porqué del listado (la regla de estado escrita dos veces, en PHP y en SQL, y el test que las compara; por qué
	se filtra por estado en la base y no en PHP —con 120 mil boletas la pantalla salía en blanco—; por qué el orden lleva desempate por `id`) pasa a
	`docs/LISTADO-DE-BOLETAS.md`, con el texto original completo. En el código queda un resumen por método; las anotaciones de tipos se quedan.
	El código no cambia. En el documento, la referencia vieja a `listado()` pasó a `pagina()`, que es como se llama hoy el método.

## Email falso en el CSV, LTV aparte y menos repetición en las vistas (25-dic-2026)
- 🐛 El CSV de Cobranza exportaba el email `…@anonimizado.invalid` de un cliente anonimizado, que la pantalla ya ocultaba.
- ♻️ El LTV (`cobradoNetoPorClienteSql()` y `ltvPorCohorte()`) pasa de `SegmentacionRepository` a `Reportes/LtvRepository`.
- ♻️ `views/_filtro_de_periodo.php` reemplaza tres copias del formulario, y `comparaciones()` tres pares de insignias.

## Fechas límite y zonas horarias (25-dic-2026)
- 🐛 La ficha del cliente avisaba «de hace más de un año» el mismo día del aniversario: comparaba con la hora actual.
- 🧪 La suite fallaba con `APP_TIMEZONE` distinto de UTC (daba las horas por UTC) y un 29 de febrero (restaba años con
  `modify()`, que se pasa a marzo). La app estaba bien en los dos casos.

## Pruebas de las altas y de las tasas sin repetición (25-dic-2026)
- ♻️ `tests/Http/FormulariosDeAlta.php`: los tres formularios de alta (boleta, pago y cliente) llenos y con sus tokens; cada prueba dice solo el campo que
	cambia. Las limpiezas pasan a `BorradoDeAltas.php`. `RangoDeEdadPantallaTest` y `DevolucionDeNotasTest` heredan de `AltasTestCase` en vez de copiarlo.
- ♻️ `ActualizadorDeTasasTestCase::actualizar()` reemplaza la misma llamada larga en tres clases.
- Solo cambian pruebas: son las mismas 1.107, con las mismas aserciones en cada una.

## Más errores y menos repetición (25-dic-2026)
- 🐛 Un pago con `boleta_id=abc` se guardaba como anticipo, sin su boleta. Ahora se rechaza (`Peticion::idOpcional()`), y un id como
	`1abc` ya no vale por `1` en ninguna pantalla.
- 🔒 `bin/anonimizar.php --deshacer` imprimía el email del cliente si otro ya lo usaba. Los errores de la base salen sin la fila, en la consola
	y en el log (`Database::mensajeSinDatos()`).
- 🐛 Buscar el cliente «0» en Pagos o Cobros mostraba los de todos.
- 🐛 «Boleta #5 creada» se repetía en cada página de la lista: los enlaces no llevan la confirmación.
- 🐛 Una pantalla que fallaba a la mitad salía delante de la página de error. `purgar_anonimizados` sin base mostraba la traza de PHP.
- ♻️ Las tres altas comparten `EnvioUnico::procesar()`; `Peticion::esPost()` reemplaza 12 comparaciones, y `comprobar_acceso` lee
	con `Argumentos`.
- ♻️ `recrear_con_datos_de_ejemplo` (331 → 76): el generador pasa a cuatro clases de `src/Desarrollo/`. Los datos son los mismos.

## Cargar mientras se anonimiza (25-dic-2026)
- 🐛 Si alguien anonimizaba a un cliente mientras otra persona le cargaba una boleta o un pago, o anotaba una devolución,
  la operación usaba el cliente leído antes: el nombre real quedaba **para siempre** en la auditoría (y la boleta o el pago,
  en un anonimizado). Las tres bloquean ahora la fila del cliente y la vuelven a leer (`ClienteRepository::porIdConCandado()`).

## La primera carga de tasas no pierde lo que se está guardando (25-dic-2026)
- 🐛 Una boleta, un pago o una nota que se guardaba durante la primera carga real de su moneda se quedaba con la tasa de
  ejemplo para siempre. La reexpresión espera ahora a las escrituras en curso y frena las nuevas mientras dura (`LOCK TABLE`).

## La carga de tasas ya no se traba con un pago en curso (25-dic-2026)
- 🐛 El candado de tablas de la entrada anterior podía cruzarse con un pago a medio guardar: PostgreSQL abortaba la carga o el
  pago (error 500). Ahora no se toma ningún candado de tabla durante la carga: se confirma la tasa, se espera sin retener nada a
  quienes estaban guardando y se reexpresa otra vez.

## El enlace de correo no puede agregar destinatarios (25-dic-2026)
- 🐛 Un email como `a?bcc=otro@ejemplo.com` es válido, y el `mailto:` de Cobranza lo ponía tal cual: al escribirle al deudor se
  mandaba copia oculta a un tercero. `enlace_de_correo()` codifica el destino.
- 📝 README: los parámetros de `DATABASE_URL` (como `sslmode`) se ignoran; para exigir TLS, `PGSSLMODE`.

## `sslmode` de `DATABASE_URL` se respeta (25-dic-2026)
- 🔐 `?sslmode=require` (o `verify-full`) se ignoraba: la app y el respaldo conectaban sin exigir TLS. Ahora llega a la
  conexión y a `pg_dump`; también se puede definir como `DB_SSLMODE`. Un valor que no sea de PostgreSQL es un error.

## Documentación de `ReglasDeCliente` fuera del código (25-dic-2026)
- 📝 `ReglasDeCliente` (118 → 98): el porqué de las reglas del alta (la casilla de «sin restricciones» y su constancia en la auditoría, por qué el
	idioma se normaliza, por qué el chequeo del país va antes que el de la edad) pasa a `docs/REGLAS-DE-CLIENTE.md`, con el texto original completo.
	En el código queda un resumen de una línea por miembro y las anotaciones de tipos de `errorDelAlta()`. El código no cambia.

## `Validacion` partida por responsabilidad (25-dic-2026)
- 🧩 `Validacion` (157 líneas) hacía cuatro cosas distintas. Ahora son cuatro clases de entre 31 y 77 líneas, y el código de cada método se movió tal cual:
	- `ValidacionDeMontos` (38): `MONTO_MAXIMO`, `montoEnRango()` y `montoCabeEnLosDecimales()`.
	- `ValidacionDeTextos` (42): los `MAX_*` de los textos libres, `primerTextoLargo()` y `emailEsValido()`.
	- `ValidacionDeFechas` (31): `fechaEsValida()` y `fechaNoEsFutura()`.
	- `Validacion` (77) se queda con `faltanCampos()`, `errorDeCamposYMonto()`, `idDesdeTexto()`, `ID_MAXIMO` y `mensajeDeConflicto()`, que juntan las demás.
- Los llamadores (reglas de boleta, pago y cliente, `FiltroDePeriodo`, `MonedaRepository`, las vistas de alta y la función de montos de la vista) apuntan a la clase nueva. Las 18 pruebas de `ValidacionTest` pasaron tal cual a un archivo por clase.
- El comentario de los largos máximos estaba suelto sobre `ID_MAXIMO`, lejos de sus constantes: ahora va junto a los `MAX_*`.

## Formularios de cliente como los demás (25-dic-2026)
- 🎨 «Anonimizar cliente» y «Corregir rango de edad» no tenían la clase de los formularios: campos y botón salían sin estilo. Usan
  `form-alta`, `_error.php` y `.boton-peligro` (el rojo estaba copiado en dos vistas).
- 📝 `.env.ejemplo`: si se usa `DATABASE_URL` hay que comentar las `DB_*`, que le ganan y venían con marcadores sin completar.

## Los errores de las tasas no muestran la clave aunque la URL lleve usuario (25-dic-2026)
- 🔐 Con `TASAS_URL=https://usuario:clave@…/RUTA-CON-CLAVE`, PHP reescribe la URL en su aviso, la censura no coincidía y la clave de
  la ruta salía en el error (correo del cron, logs). Ahora se reemplaza lo que va entre los paréntesis, sin compararlo.

## Un cursor de auditoría con el año 0000 ya no da error 500 (26-dic-2026)
- 🐛 `?page=auditoria&antes=0000-01-01 00:00:00,1` pasaba la validación de PHP y PostgreSQL lo rechazaba. El cursor usa la misma
  `ValidacionDeFechas::fechaEsValida()` que los formularios y cae en la primera página, como cualquier cursor inválido.

## Pulido de la documentación (25-dic-2026)
- 📝 `00-CONTEXTO_IA.md`: nombra `docs/` (dónde quedó el porqué largo de las reglas) y las cuatro clases de validación de `Dominio/`, que antes no aparecían.
- 📝 `02-PENDIENTES.md`: el ítem 5 dice cómo está hoy lo de los archivos de más de 100 líneas (ninguno pasa de 100 de código; los que quedan hay que partirlos, no aligerarlos).
- Sin cambios, porque ya estaban al día: `00-LEEME.md` y `deploy/desplegar-vps.sh`. El diagnóstico no encontró errores en el código, los enlaces ni los secretos.

## Probado en Ubuntu 26.04 y `Config` partido (26-dic-2026)
- 🐧 Los pasos del LÉEME (del 4 al 11) y la suite completa pasan en Ubuntu 24.04 y 26.04 limpios, en un
	contenedor sin salida a internet: la descarga de las tasas y los crons corriendo solos no se probaron. En 26.04 los paquetes son `php8.5-*`: con
	los nombres del LÉEME, `apt` no instalaba nada. Ahora lo dice. Cómo se probó y qué falta: `02-PENDIENTES.md`.
- 📝 El README decía que la cookie `Secure` pedía agregar una cabecera en nginx: el `fastcgi_params` de Ubuntu ya alcanza.
- ♻️ `Config` (164 → 98) queda solo con las variables de entorno: las credenciales pasan a `Nucleo/CredencialesDeLaBase`, la lectura de
	`DATABASE_URL` a `UrlDeLaBase::variable()` y `Config::dinero()` a la función de vistas `dinero_usd()`.

## Las tasas de cambio tienen su archivo de helpers, y la documentación nombra `DB_SSLMODE` (26-dic-2026)
- 🧩 `tasa_en_usd()`, `unidades_por_usd()`, `cambio_de_tasa()` y `cotizacion_de_tasa()` pasan de `dinero.php` a
  `Vista/funciones/tasas.php`, sin cambiar. Al actualizar una copia instalada hay que correr `composer install` (o `dump-autoload`).
- 📝 `README.md` y `00-CONTEXTO_IA.md` nombran `DB_SSLMODE` junto a las otras `DB_*`.

## Accesibilidad: contraste, enlaces, encabezados y tablas (26-dic-2026)
Se pasó axe-core por todas las pantallas, en tema claro (1280 px) y oscuro (360 px):
- 🎨 Textos, insignias, avisos y botones llegan a un contraste de 4,5. Los colores de los gráficos no cambian, salvo el tono
  `--seq-450`, apenas más oscuro, y el texto de las dos celdas claras de cohortes, que pasa a ser oscuro.
- 🔗 Los enlaces dentro de un texto van subrayados.
- ♿ Las columnas sin título tienen uno para lectores de pantalla, y las tablas anchas se pueden desplazar con el teclado.

## El rango Desde/Hasta tiene su clase (26-dic-2026)
- 🧩 Lo tipeado en Desde/Hasta, su validación y el motivo por el que se ignora pasan de `FiltroDePeriodo` a
  `Consulta/RangoPersonalizado`, sin cambiar lo que hacen. `FiltroDePeriodo` baja de 141 a unas 100 líneas.

## Nombres más claros y menos repetición en las vistas (26-dic-2026)
- 🏷️ `_filtro_de_periodo.php` → `_formulario_de_periodo.php` (el formulario entero) y `_filtro_fechas.php` →
  `_campos_de_periodo.php` (solo los campos). En ese formulario `$pagina` era el `?page=`, cuando en los listados es el número
  de página: ahora es `$ruta`. En Clientes, `$q` y `$query` pasan a `$busqueda` (el `?q=` de la URL no cambia).
- ♻️ El buscador por cliente de Cobros y Pagos es `_campo_cliente.php`; los estilos en línea repetidos son `.a-la-derecha` y
  `.nota-al-pie`.

## La lista de tablas con tasa del día está en un solo lugar (26-dic-2026)
- ♻️ `boletas`, `pagos` y `notas_credito` estaban escritas en tres archivos: ahora son `ReexpresionDeTasas::SIN_FILAS`, y
  `repasar()` suma las dos vueltas (lo hacía a mano `ActualizadorDeTasas`).
- ♿ Los encabezados de las tablas dicen si son de columna o de fila (`scope`).


## `BoletaRepositoryTest` partido por temas (25-dic-2026)
- 🧩 La paginación pasa a `BoletaPaginacionTest` y el orden de la ficha a `FichaDeClienteOrdenTest`; lo que repetían
  (pedir el cliente #1 y crear una boleta) está en `BoletaRepositoryTestCase`. Las mismas pruebas y comprobaciones.

## Un solo registro del funnel por cliente (27-dic-2026)
- 🐛 C1 · La base permitía dos registros del funnel para el mismo cliente, y «Ingresos por canal» contaba su cobro dos veces.
  La migración `025` agrega un índice único sobre `usuarios_funnel.cliente_id` (los registros sin cliente no cuentan). La app no
  crea esos registros; solo podía pasar con una carga de datos externa.
- ⚠️ Al actualizar: `php bin/migrar.php`. Si la base ya tiene duplicados, la migración falla sin cambiar nada; la consulta para
  verlos está en el propio archivo.

