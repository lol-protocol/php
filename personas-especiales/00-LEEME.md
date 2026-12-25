# 🛡️ personas-especiales · guía rápida

Guarda los pedidos de personas que **no quieren aparecer** en la genealogía, y dice a quién no hay que mostrar.

## 🙋 Qué es, sin tecnicismos
- 📥 Alguien pide no ser mostrado, y dice por qué eligiendo de una lista corta.
- 🔎 Una persona revisa y acepta o rechaza.
- 🙈 Si se acepta, esa persona no sale en listas, conexiones ni exportaciones.
- 🚫 **No clasifica a nadie:** no guarda religión, origen ni pertenencia a un grupo.

## 🌐 ¿Dónde se usa?
En el sitio de genealogía (`url-routing/`), que tiene su propia versión de estas tablas: el formulario está en `/q/{id}/` y el panel de revisión en `/x/`. Esta carpeta es la librería de referencia: no tiene página web.

## 🪟 Correr las pruebas (Windows)
1. 🐘 Instala PHP 8.1 o más con `mbstring` y `pdo_pgsql`, Composer y PostgreSQL.
2. 💻 En PowerShell, dentro de `personas-especiales\`: `composer install` y `vendor\bin\phpunit`

⚠️ Con `TEST_PG_DSN` definida, las pruebas **borran las tablas**: usa solo una base de prueba. Sin ella, las de base de datos se omiten.

## 🖥️ Al VPS
No se despliega sola. Lo que ve la gente se publica con `url-routing/`.

## 📚 Más
`README.md`, `docs/INTEGRACION.md`, `docs/FORMULARIO-Y-PANEL.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
