# 📌 Pendientes

## 🟠 Media
- **Uzbekistán (privacy-laws)**: la fuente (`ziraatbank.uz/...`) da 404 y la buena está en `lex.uz`, que esta sesión no resuelve.
  Necesita que alguien abra el dominio.
- **San Marino (privacy-laws)**: no tiene fuente primaria.
- **Textos oficiales**: contrastar valores `(unconfirmed)` pide abrir los dominios de cada fuente.
- **Rama de datos `datos/leyes-textos-*`**: correr una vez `laws-textos-oficiales.yml` para ver que la migración a
  `countries/cache/…` funciona con la rama real (solo se probó con un remoto de juguete).

## 🟡 Baja
- **Kirguistán**: `reestr.dpa.gov.kg/en/npa/4` dio 404 en una corrida; confirmar y, si sigue muerto, `npm run replace-url`.
- **Indonesia (ID)**: `pending_date` 2027-01-16, revisar cuando llegue.
- **`LEGACY_MASTER_CSVS`**: retirarlo (está marcado `@deprecated`) cuando ningún PR abierto tenga su base antes de #1014.
- **PHPStan nivel 5**: los avisos que quedan son constantes que define el envoltorio de cada módulo (`MODULE_DIR`, `USER_AGENT`, `BUNDLE_KEY`, `UNIT`, `SCRIPT_FILE`, `URL_FIELD`), no errores. La CI no lo corre aquí.
- **Ramas viejas** `…-fetch` y `…-copyright`: borrarlas las decide la persona.
- **Despliegue**: no está descrito en el repositorio para estas carpetas; si hace falta, hay que decir qué se despliega y dónde.
