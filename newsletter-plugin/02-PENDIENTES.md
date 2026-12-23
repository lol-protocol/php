# Pendientes

Lo que falta, por prioridad. La lista completa y su historia están en [`docs/05-riesgos-y-pendientes.md`](docs/05-riesgos-y-pendientes.md), sección «Decisiones pendientes»: ahí manda si algo difiere.

## 🔴 Bloquean empezar a implementar

Salvo los cálculos puros, que ya se pueden escribir (docs/05, decisión 55).

- Que Conce valide el contrato del carril de notificaciones y la lista de campos sensibles (docs/05, pendientes 2 y 3).
- Cotejar `docs/06` con el texto oficial de la Ley 21.719, incluido si basta el consentimiento del familiar (docs/05, pendientes 1 y 4).

## 🟠 Faltan datos tuyos

- Proveedor de correo y país de sus servidores (docs/05, pendiente 6).
- País del VPS del host (pendiente 7).
- Qué hace el respaldo del VPS del host y que cubra el PostgreSQL del plugin (pendiente 9).
- Confirmar PHP 8.3 en los VPS de Conce y POS (pendiente 5).

## 🟢 No bloquean

- Qué recibe en POS quien tiene entre 1 y 39 títulos o no tiene colección ni actividad, y hasta cuándo se reintenta el envío del día 15 (docs/05, pendientes 10 y 11).
- Idioma del boletín y de los avisos: se decide al implementar (pendiente 8).
- Qué PHP trae Ubuntu 26.04, para decidir si se suma a la matriz de CI de `.github/workflows/pruebas-newsletter-plugin.yml`.
