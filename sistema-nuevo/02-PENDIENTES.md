# 📝 Pendientes de sistema-nuevo

Lo que queda, por prioridad. 🧑 = lo decide o lo hace una persona.

## 🔴 Alta
- 🧑 Definir cómo se mantienen vivos los servicios en el VPS (Java, PHP y panel): el repositorio no trae unidades de systemd.
- 🧑 Poner `BACKOFFICE_BD_CLAVE` propia en cada servidor (`.env.ejemplo`): la de desarrollo está en el código.

## 🟡 Media
- 🧑 Un solo usuario admin demo: para un despliegue real hay que sacarlo del código y permitir más de uno.
- 🔎 La CI corre PHP 8.4: sumar 8.3 (Ubuntu 24.04) y 8.5 (26.04) a `.github/workflows/pruebas-backoffice.yml`.
- 🪟 Documentar cómo se copian los cambios desde Windows al VPS (no consta).

## 🟢 Baja
- 🔎 Archivos que aún pasan de 100 líneas y son cohesivos: `AlmacenAcciones`, `Primitivas`, `InterruptoresApi`, los diccionarios i18n y las hojas de estilo.
- 🔎 Suites e2e largas: `peticiones-api`, `panel-nuevas-features`, `panel-inactividad`, `panel-filtros`.
