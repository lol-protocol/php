# 📝 Cambios del pulido (2026-12-17)

- ✅ C2 · `leyes-comunes/README.md` · la lista de copias vigiladas nombra `api/routes.php`, los dos routers de fixtures y `e2e/browser.js` (48); `run-main.js` pasa a `js/run-main.js`.
- ✅ C3 · `leyes-comunes/js/record-changes/record.js`, `privacy-laws/scripts/lib/dataset/constants.js`, `copyright-laws/scripts/lib/dataset/constants.js` · el respaldo a la ruta vieja del CSV queda marcado `@deprecated` (desde 2026-12-17, #1014).
- ✅ D1 · `leyes-comunes/00-LEEME.md` · guía corta; sin pasos de VPS porque estas carpetas no se despliegan.
- ✅ D2 · `leyes-comunes/00-CONTEXTO_IA.md` · stack, arquitectura, decisiones y comandos.
- ✅ D4 · `leyes-comunes/02-PENDIENTES.md` · lo que queda, con prioridad.
- ⛔ C1 · PR #1019 es de otra sesión y esta solo puede empujar a su propia rama: se avisó con un comentario.
- ⛔ C4, C5, C6 · piden abrir dominios o correr un workflow: están en `02-PENDIENTES.md`.
- ➖ C7 · sin cambio (avisos que ya existían; la CI no corre PHPStan aquí).
- ⛔ D3 · no se hizo: no hay despliegue descrito y no se inventa uno.

## Segunda pasada (2026-12-18)

- ✅ C1 · `leyes-comunes/02-PENDIENTES.md` · se quita el pendiente del manifiesto (#1019 ya se fusionó y sus rutas están al día).
- ⛔ C2 · Uzbekistán y San Marino: siguen en `02-PENDIENTES.md`; piden abrir `lex.uz`.
- ⛔ C3 · migración de la rama de datos: sigue en `02-PENDIENTES.md`; pide correr `laws-textos-oficiales.yml`.
- ➖ C4 · `chat-con-libros/` no es de este proyecto: no se toca.
- ⛔ D3 · no se hizo: estas carpetas siguen sin despliegue descrito.

## Lo que no se usaba, a `_Garbage/` (2026-12-23)

- ✅ `leyes-comunes/_Garbage/` · CSS, `LEGACY_MASTER_CSVS`, `$run['problems']`, `filters-synthetic.js` y los `.gitkeep`; el detalle, en su `README.md`.
- ✅ `database_schema.sql` de los dos módulos · 6 tablas siempre vacías, lo que las leía y los índices repetidos, a `_Garbage/`; corregida la consulta de ejemplo del promedio de años.

## Estilos por responsabilidad (2026-12-25)

- ✅ `leyes-comunes/web/app/styles/` · 4 hojas (una de 645 líneas) pasan a 16; los colores de cada tema se deciden solo en `tokens.css` (y los del gráfico, en `chart/frame.css`).
- ✅ `leyes-comunes/php/html-to-text/Blocks.php` · los dos recorridos de un nodo comparten `parts()`.

## Pendientes retomados (2026-12-25)

- ✅ San Marino (privacy-laws) · la fila sale del texto consolidado oficial de la Ley 171/2018; el enlace anterior era solo un decreto que la modifica.
- ✅ Mónaco (copyright-laws) · la fila sale de la Ley 491 en Legimonaco y anuncia la Ley 1.604, en vigor desde el 2028-01-01.
- ✅ Kuwait y Malawi (copyright-laws) · se quita la multa de 100.000 KD (era de la ley de 2016, derogada) y lo que ninguna fuente abierta respaldaba.
- ✅ 4 `.gitkeep` más, a `_Garbage/`.
- ✅ Uzbekistán y Gabón (privacy-laws) · filas desde el texto de la ley (`lex.uz` y el Journal Officiel); varios artículos estaban mal citados.
- ✅ Kirguistán (privacy-laws) · la Ley 58 de 2008 ya no rige: la fila pasa al Código Digital n.º 178, en vigor desde febrero de 2026.
- ✅ Rama de datos de textos · la migración a `countries/cache/…` funcionó con la rama real.

## PHP 8.5 (2026-12-25, #1795)

- ✅ C3 · `leyes-comunes/php/cache-texts/fetch-once.php` · sin `curl_close()`, obsoleta en PHP 8.5 y sin efecto desde PHP 8.0.

## Tercera pasada (2026-12-25)

- ✅ C1 · `leyes-comunes/php/cache-texts/` · si la dirección de un PDF devuelve una página web, se omite y se avisa; antes se guardaba como si fuera la ley.
- ✅ C2 · privacy-laws · 13 valores con solo una web comercial detrás bajan de `high` a `medium`.
- ✅ C3 · Uzbekistán (privacy-laws) · la autoridad es la del art. 8 de la ley y las multas ya tienen fuente (`medium`).
- ✅ C4 · Kosovo (copyright-laws) · el enlace ya no lleva a la ley derogada de 2011, sino a una nota sobre la de 2023; el texto sigue pendiente.
- ✅ C5 · Trinidad y Tobago (privacy-laws) · la entrada en vigor cita el texto oficial de la ley (art. 1(2)).
- ✅ C6 · Nueva Zelanda (privacy-laws) · el dato genético cita la página del código de salud y dice solo lo que consta.
- ✅ C7 · `.github/workflows/laws-modules.yml` · las pruebas corren también en PHP 8.3 y 8.5.
- ✅ D1 · `leyes-comunes/00-LEEME.md` · pasos de Windows al VPS. D2 · `00-CONTEXTO_IA.md` · el despliegue.
- ✅ D3 · `leyes-comunes/despliegue/desplegar-vps.sh`, `.env.ejemplo` y su prueba, `leyes-comunes/desplegar-vps.test.js`.
- ✅ D4 · `leyes-comunes/02-PENDIENTES.md` · al día.
