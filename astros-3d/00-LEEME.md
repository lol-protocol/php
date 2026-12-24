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

Se publica junto a `efemerides/`, en `/astros-3d/` de tu dominio. Desde `vps-setup`:

```
./remote-run.sh 05_B-deploy-paginas-astros.sh tudominio.com
```

Sin `vps-setup` en el servidor, usa `efemerides/despliegue/desplegar-vps.sh`, que sube las dos (ver `efemerides/00-LEEME.md`).

Es una carpeta de archivos estáticos: basta que un servidor web la sirva tal cual.

## 📚 Más detalle

- `README.md`: contenido de cada carpeta y decisiones del proyecto.
- `00-CONTEXTO_IA.md`: para pasárselo a otra IA.
- `02-PENDIENTES.md`: lo que queda por hacer.
