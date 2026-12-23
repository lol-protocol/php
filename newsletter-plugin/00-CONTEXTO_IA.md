# Contexto para otra IA

Resumen de `newsletter-plugin/`. Si algo difiere, mandan [`CLAUDE.md`](CLAUDE.md) y [`docs/01-politicas.md`](docs/01-politicas.md).

- **Qué es:** diseño de un plugin de boletín reutilizable para Conce (genealogía) y Plataforma POS, con un core común y una estrategia de programación por plataforma. Del plugin solo hay cálculos puros, en `plugin/` (docs/05, decisión 55): el perfil y la ventana de envío de Conce y de POS, y la agrupación de novedades.
- **Stack decidido:** PHP 8.3 plano con PDO, sin framework; un PostgreSQL propio por integración, en el VPS del host; cron horario en UTC en ese VPS; correo por `MailSender` del host, que envía por un proveedor externo. Falta confirmar PHP 8.3 en los VPS.
- **Arquitectura:** [`docs/03-arquitectura.md`](docs/03-arquitectura.md) (diagramas Mermaid). Dos carriles: el boletín periódico y, solo en Conce, el carril de notificaciones en tiempo real.
- **Decisiones:** historial en [`docs/00-inconsistencias.md`](docs/00-inconsistencias.md) y lista en [`docs/05-riesgos-y-pendientes.md`](docs/05-riesgos-y-pendientes.md).
- **Ley 21.719:** [`docs/06-ley-21719.md`](docs/06-ley-21719.md), sin cotejar con el texto oficial.
- **Comprobador de documentos:** `src/` (helpers `Documentos`, `Markdown`, `Tabla`, `Citas`, `Indice`, `Abiertas`, `Modelo`, `Diferencias`, `Resultado`, `Informe`, y una clase por comprobación en `src/Comprobaciones/`), sin dependencias. Comandos, desde esta carpeta: `php bin/comprobar-docs.php` y `php pruebas/ejecutar.php`. La CI es `.github/workflows/pruebas-newsletter-plugin.yml`.
- **Convenciones del repo:** responder y documentar en español; PR en borrador, uno por carpeta; sin forzar pushes.
