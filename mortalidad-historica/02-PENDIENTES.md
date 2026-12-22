# Pendientes

## 🔴 Alta (necesitan una sesión con acceso a esos sitios)
1. Verificar las cifras de epidemias y de Chile contra fuentes (hoy casi todo es `borrador`).
2. Hitos de registro civil de unos 60 países.
3. Tablas del INE de Chile.

## 🟡 Media
4. Enlazar `PRIVACIDAD.md` desde `../CUMPLIMIENTO-LEY-21719.md` cuando se fusione el PR #743.
5. Confirmar qué se publica en el VPS (hoy `vista.html`, `php/src` y `datos`, un supuesto) y el destino de `despliegue/.env`.
6. Probar en Python 3.10 y en Ubuntu 26.04 (solo se probó 3.11 a 3.13 y PHP 8.1, 8.3 y 8.4).

## 🟢 Baja
7. Ningún archivo de código ni de pruebas pasa de cien líneas (`validacion_base.py` y `validacion_campos.py`, `php/src/Mortalidad.php` con sus traits `ConsultasDe*.php`, las pruebas por tema). Si uno vuelve a pasar, se modulariza por tema, sin recortarlo.
8. Borrar desde GitHub las ramas remotas ya fusionadas `ccr-dc97356a-ngq3gb-*`.

## ⛔ No se hace
- Revisión por hablantes nativos del glosario.
- Datos de personas reales.
