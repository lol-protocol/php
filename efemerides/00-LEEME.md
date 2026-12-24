# ☀️🌙 Efemérides · guía rápida

Dice dónde estaban el Sol, la Luna y los planetas (de Mercurio a Neptuno) en una fecha, en qué signo y en qué fase iba la Luna. También qué planetas parecen retroceder, las lunas nuevas y llenas cercanas, los solsticios y equinoccios del año y los ángulos entre astros. Es astronomía: no hace lecturas astrológicas.

## ▶️ Usarlo en tu computador (Windows)

1. 📂 Abre la carpeta `efemerides`.
2. 🖱️ Doble clic en `index.html`: se abre en el navegador.
3. 📅 Escribe la fecha, elige el calendario (juliano o gregoriano) y pulsa calcular. Con la latitud y la longitud, dice también a qué hora salió y se puso el Sol.

🔒 Ni la fecha ni el lugar salen de tu navegador: no se envían ni se guardan en ningún lado.

## 🧪 Probar que todo funciona

Necesitas Node 22 (<https://nodejs.org>) y PHP 8.1 o más. En una terminal, dentro de `efemerides`:

```
node --test "pruebas/js/*.test.js"
node herramientas/generar.js --comprobar
php php/pruebas/ejecutar.php
```

Si cambias `datos/estatico/modelo.json` o el cálculo de `js/nucleo/`, corre `node herramientas/generar.js` y guarda lo que cambie.

## 🌐 Subirlo al VPS

Desde la carpeta `vps-setup`, con tu dominio:

```
./remote-run.sh 05_B-deploy-paginas-astros.sh tudominio.com
```

Queda en `/efemerides/`, junto a `/astros-3d/` y a la landing. El detalle está en `vps-setup/README.md`.

Sin `vps-setup` en el servidor, desde `efemerides`: copia `despliegue/.env.ejemplo` a `despliegue/.env`, complétalo y corre:

```
./despliegue/desplegar-vps.sh             # solo simula
./despliegue/desplegar-vps.sh --aplicar   # respalda lo publicado y copia
```

La página es una carpeta de archivos estáticos. El port a PHP (`php/`) es para el lado del servidor y no hace falta para la página.

## 📚 Más detalle

- `README.md`: uso en JS y PHP, exactitud medida y decisiones.
- `00-CONTEXTO_IA.md`: para pasárselo a otra IA.
- `02-PENDIENTES.md`: lo que queda por hacer.
