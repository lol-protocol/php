# Gantt · Conce · Implementación del plugin (referencia para el equipo)

**[SUPUESTO]** Fechas orientativas. Dependen de la resolución de las decisiones pendientes en docs/05-riesgos-y-pendientes.md.

```mermaid
gantt
  title Genealogía · Implementación del plugin en Conce
  dateFormat YYYY-MM-DD
  axisFormat %b %y
  section Diseño
  Diseño y políticas               :g3a, 2026-12-01, 30d
  section Core
  Suscripción, perfiles y tokens   :g3b, 2027-01-04, 45d
  Cola y agrupación                :g3c, 2027-02-01, 21d
  Adaptador de correo del host    :g3d, 2027-02-15, 14d
  Contrato del carril de notificaciones :milestone, g3e, 2027-02-28, 0d
  Adaptador de notificaciones, reintentos y alerta :g3f, 2027-03-01, 35d
  Destinatarios y familiares       :g3n, 2027-03-22, 35d
  Proveedor de contenido Conce     :g3g, 2027-03-15, 30d
  section Pruebas y salida
  Pruebas con datos reales         :crit, g3h, 2027-04-26, 30d
  Piloto con usuarios              :g3i, 2027-05-27, 45d
  Ajustes de umbral y perfiles     :g3j, 2027-07-12, 30d
  Producción                       :milestone, g3k, 2027-08-16, 0d
  Operación y monitoreo            :g3l, 2027-08-17, 120d
  Revisión de año corrido          :milestone, g3m, 2027-12-31, 0d
```

## Notas
- El hito del contrato del carril de notificaciones es bloqueante para el adaptador. Sin él no se puede avanzar en esa parte.
- Las pruebas con datos reales usan los umbrales de perfil con valores iniciales; su calibración va en «Ajustes de umbral y perfiles».
- Recalculado el 16-dic-2026 con el alcance actual (tokens de enlace, destinatarios y familiares, reintentos y alerta): la producción pasó de fines de julio a mediados de agosto de 2027.
- Los escenarios de docs/gantt/ son ilustrativos y no comprometen estas fechas.
- El arranque del boletín no tiene fecha firme (docs/05, decisión 13): el piloto y la producción de este Gantt son orientativos.
