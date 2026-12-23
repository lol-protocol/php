# 📬 Plugin de newsletter (Conce y Plataforma POS)

Hoy esta carpeta es **casi solo diseño**: del plugin solo existen unos cálculos, en `plugin/` (la lista está en [`README.md`](README.md)). También hay un revisor que comprueba que los documentos no se contradigan entre sí.

## 🚀 Qué hacer

1. 📖 Para entender el diseño, empieza por [`README.md`](README.md) y [`docs/07-resumen-para-conce.md`](docs/07-resumen-para-conce.md).
2. ✅ Antes de empujar cambios a los documentos, desde esta carpeta (necesita PHP 8.3):
   - `php bin/comprobar-docs.php`
   - `php pruebas/ejecutar.php`
3. 🔀 Un PR por carpeta, en borrador. Quién lo fusiona y cuándo lo dice el [`CLAUDE.md` de la raíz](../CLAUDE.md).

## 🖥️ Windows → VPS

Todavía no hay nada que copiar al VPS: el plugin no está implementado (solo unos cálculos sueltos), y el país, el respaldo y la versión de PHP del VPS del host siguen sin confirmar (ver [`02-PENDIENTES.md`](02-PENDIENTES.md)). Cuando exista el código, aquí van los pasos.

## 🧭 Más contexto

- Para otra IA: [`00-CONTEXTO_IA.md`](00-CONTEXTO_IA.md).
- Lo que falta: [`02-PENDIENTES.md`](02-PENDIENTES.md).
