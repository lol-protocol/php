# 📝 Pendientes de sistema-nuevo

Lo que queda, por prioridad. 🧑 = lo decide o lo hace una persona.

## 🔴 Alta
- 🧑 Definir cómo se mantienen vivos los servicios en el VPS (Java, PHP y panel): el repositorio no trae unidades de systemd.
- 🧑 Poner `BACKOFFICE_BD_CLAVE` propia en cada servidor (`.env.ejemplo`): la de desarrollo está en el código.

## 🟡 Media
- 🧑 Dar al proxy web su archivo de nginx completo (dominio y certificado) y probarlo en el servidor: `00-LEEME.md` trae solo los bloques `location`.
- 🧑 Un solo usuario admin demo: para un despliegue real hay que sacarlo del código y permitir más de uno.
- 🧑 Probar en un servidor real los pasos de Windows al VPS (`00-LEEME.md`): están escritos con git, pero todavía no hay servidor.

## 🟢 Baja
- 🔎 Archivos que aún pasan de 100 líneas y son cohesivos: `AlmacenAcciones`, `Primitivas`, `InterruptoresApi`, los diccionarios i18n y las hojas de estilo.
- 🔎 Suites e2e largas: `peticiones-api`, `panel-nuevas-features`, `panel-inactividad`, `panel-filtros`.
