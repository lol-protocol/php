# 📌 Pendientes de `document-formats/`

Salen del `README.md` y de `docs/DataQuality.md`.

## 🔴 Alta
Nada.

## 🟡 Media
1. **Decidir a qué plataforma pertenece** (genealogía o POS). Por eso está fuera de `interruptores/`.
2. **Traducciones sin revisión nativa:** los 30 idiomas de la demo y los nombres de los tipos de papel.

## 🟢 Baja
3. **Datos que ninguna prueba contrasta con una fuente:** márgenes de libros, pesos y DPI recomendados, compatibilidad regional y las columnas `release_year` y `refresh_hz` de teléfonos, tabletas y lectores.
4. **Las descripciones y usos** de cada formato están escritos a mano y sin comprobar.
5. **La API REST** es solo una especificación. Falta decidir si se necesita un servidor.
6. **Despliegue:** `despliegue/desplegar-vps.sh` no se probó contra un servidor real; faltan el servidor y la ruta.
7. **Python de la prueba de navegador:** la CI usa 3.13 y Ubuntu 24.04 trae 3.12; no se ha probado en 3.12.
