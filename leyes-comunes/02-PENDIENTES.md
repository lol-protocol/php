# 📌 Pendientes

## 🟠 Media
- **Uzbekistán (privacy-laws)**: la fuente (`ziraatbank.uz/...`) da 404 y la buena está en `lex.uz`, que esta sesión no resuelve.
  Necesita que alguien abra el dominio.
- **Kuwait y Malawi (copyright-laws)**: falta leer el texto oficial. WIPO Lex devuelve su ficha en vez del PDF (ni desde el runner), y `malawilii.org` da 403.
- **Textos oficiales**: contrastar valores `(unconfirmed)` pide abrir los dominios de cada fuente.
- **Rama de datos `datos/leyes-textos-*`**: correr una vez `laws-textos-oficiales.yml` para ver que la migración a
  `countries/cache/…` funciona con la rama real (solo se probó con un remoto de juguete).

## 🟡 Baja
- **Kirguistán**: `reestr.dpa.gov.kg/en/npa/4` dio 404 en una corrida; confirmar y, si sigue muerto, `npm run replace-url`.
- **Indonesia (ID)**: `pending_date` 2027-01-16, revisar cuando llegue.
- **Mónaco (copyright-laws)**: la Ley 1.604 sustituye a la 491 el 2028-01-01 (`pending_date`); rehacer la fila ese día.
- **Barbados (copyright-laws)** y **Sri Lanka (privacy-laws)**: sin fecha de entrada en vigor publicada (visto el 2026-12-25); volver a mirar en unas semanas.
- **PHPStan nivel 5**: los avisos que quedan son constantes que define el envoltorio de cada módulo (`MODULE_DIR`, `USER_AGENT`, `BUNDLE_KEY`, `UNIT`, `SCRIPT_FILE`, `URL_FIELD`), no errores. La CI no lo corre aquí.
- **Ramas viejas** `…-fetch` y `…-copyright`: borrarlas las decide la persona.
- **Despliegue**: no está descrito en el repositorio para estas carpetas; si hace falta, hay que decir qué se despliega y dónde.
