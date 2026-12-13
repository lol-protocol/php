# 🪐 Astros en 3D · guía rápida

Un visor de 52 astros (planetas, lunas y estrellas) que se abre en el navegador. No necesita servidor ni instalar nada.

## ▶️ Usarlo en tu computador (Windows)

1. 📂 Abre la carpeta `astros-3d`.
2. 🖱️ Doble clic en `index.html`: se abre en el navegador.
3. 👆 Elige un astro en la lista. Arrastra para girarlo; rueda o pellizco para acercar.

## 🧪 Probar que todo funciona

Necesitas Node 22 (<https://nodejs.org>). En una terminal, dentro de `astros-3d`:

```
node --test "pruebas/js/*.test.js"
node herramientas/generar.js --comprobar
```

Si cambias `datos/estatico/astros.json`, corre `node herramientas/generar.js` y guarda lo que cambie.

## 🌐 Subirlo al VPS

⚠️ **Faltante:** `vps-setup/` no tiene un paso para este proyecto (sus scripts son para la landing page y las apps PHP y Python). Dime el dominio y cómo quieres publicarlo, y lo documento.

Lo único que se sabe: es una carpeta de archivos estáticos, así que basta que un servidor web la sirva tal cual.

## 📚 Más detalle

- `README.md`: contenido de cada carpeta y decisiones del proyecto.
- `00-CONTEXTO_IA.md`: para pasárselo a otra IA.
- `02-PENDIENTES.md`: lo que queda por hacer.
