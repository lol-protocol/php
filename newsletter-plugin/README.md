# Plugin de newsletter (Conce y Plataforma POS)

Plugin reutilizable que envía el boletín de cada plataforma. Se integra a una plataforma a la vez, de forma independiente, y tiene un core común con dos estrategias de programación: ventana por usuario en Conce y fecha fija (día 15 de cada mes) en Plataforma POS.

> **Estado: borrador de diseño v0.1.** Del plugin solo hay cálculos puros, en `plugin/`: el perfil y la ventana de envío de Conce y de POS, y la agrupación de novedades. Hay además un comprobador de coherencia de los documentos (ver «Comprobar los documentos»). El stack es PHP 8.3 plano con PDO y un PostgreSQL propio del plugin. Lo demás no se implementa hasta resolver las decisiones pendientes de [`docs/05-riesgos-y-pendientes.md`](docs/05-riesgos-y-pendientes.md).

## Qué hay aquí

| Archivo | Contenido |
|---|---|
| [`CLAUDE.md`](CLAUDE.md) | Reglas y fuentes de verdad para quien trabaje en esta carpeta. |
| [`00-LEEME.md`](00-LEEME.md) | Qué hacer y cómo correr el comprobador, en corto. |
| [`00-CONTEXTO_IA.md`](00-CONTEXTO_IA.md) | Stack, arquitectura, decisiones y comandos, para otra IA. |
| [`02-PENDIENTES.md`](02-PENDIENTES.md) | Lo que falta, por prioridad. |
| [`docs/00-inconsistencias.md`](docs/00-inconsistencias.md) | Contradicciones detectadas en el diseño y cómo se resolvieron. |
| [`docs/01-politicas.md`](docs/01-politicas.md) | Reglas de envío, perfiles, suscripción, carril de notificaciones, privacidad y errores. Si el código contradice este documento, gana el documento. |
| [`docs/02-diseno-funcional.md`](docs/02-diseno-funcional.md) | Componentes, interfaces mínimas, modelo de datos y casos de uso. |
| [`docs/03-arquitectura.md`](docs/03-arquitectura.md) | Vista general y flujos de cada carril. |
| [`docs/04-mockups.md`](docs/04-mockups.md) | Plantillas de correo en texto. |
| [`docs/05-riesgos-y-pendientes.md`](docs/05-riesgos-y-pendientes.md) | Decisiones pendientes, riesgos y supuestos sin validar. |
| [`docs/06-ley-21719.md`](docs/06-ley-21719.md) | Cómo afecta la Ley 21.719 al newsletter: datos que trata, obligaciones y preguntas para el texto oficial. No es asesoría legal. |
| [`docs/07-resumen-para-conce.md`](docs/07-resumen-para-conce.md) | Resumen del contrato del carril de notificaciones, con 10 preguntas, para enviar a Conce. Resume docs/02; si difieren, gana docs/02. |
| [`docs/gantt/`](docs/gantt/) | Escenarios de uso de Conce y POS, y el calendario de implementación de Conce. |
| [`plugin/`](plugin/) | El código del plugin. `Perfil/PerfilConce.php`: el perfil de frecuencia según el último login y los días entre correos. `Ventana/VentanaConce.php`: cuándo vence la ventana de una persona y su `ventana_id`. `PerfilPos.php` y `VentanaPos.php`: lo mismo para POS, con el perfil de contenido y la fecha fija mensual. `Cola/Agrupacion.php`: qué novedades pendientes van en el correo y cuáles se retiran. Las pruebas comparan sus números con las tablas de docs/01. |

Los supuestos van marcados como **[SUPUESTO]** en los documentos. Ninguno debe implementarse como definitivo sin validación.

## Comprobar los documentos

Los documentos se citan entre sí por número (decisión N, fila N, pregunta N) y repiten tablas del modelo. Para que no se desordenen hay un comprobador en PHP 8.3, sin dependencias, desde esta carpeta:

```
php bin/comprobar-docs.php     # sale con 1 si algo no cuadra
phpstan analyse                # nivel max (phpstan.neon.dist)
php pruebas/ejecutar.php       # pruebas del comprobador (casos en pruebas/casos/, apoyo en pruebas/apoyo.php)
```

Comprueba: numeración sin huecos (en la tabla de `docs/06`, que se salta filas a propósito, solo que no se repitan ni se desordenen), referencias cruzadas que existan, tablas del modelo con plazo y registro, términos de decisiones reemplazadas, y que la nota «Quedan abiertas» de `docs/00` coincida con las filas abiertas. Los helpers compartidos, cada uno con una sola responsabilidad y menos de 100 líneas: `Documentos` (carga, sección de un documento y «ruta:línea»), `Patron` (lo que encuentra una expresión regular: coincidencias, la primera, números o textos únicos), `Markdown` (secciones, líneas y listas de un texto), `Tabla` (filas, celdas y nombres de tabla), `Citas` («decisión 12», «filas 2, 3 y 5», y de qué documento son), `Referencias` (avisa de cada cita que apunta a algo que no existe), `Rutas` (dónde vive cada documento), `Indice` (las series numeradas), `Abiertas` (las filas abiertas de docs/00), `Modelo` (las tablas de docs/02, docs/01 y docs/06), `Diferencias` (un problema por cada elemento que falta de un lado), `Resultado` e `Informe` (lo que devuelve cada comprobación y cómo se imprime); `src/cargar.php` es el cargador único de bin/ y pruebas/. Una comprobación nueva es una clase en `src/Comprobaciones/` que implementa `Comprobacion` y se suma en `Comprobador::comprobaciones()`. La CI lo corre en `.github/workflows/pruebas-newsletter-plugin.yml`.
