# ☀️🌙 Efemérides · guía rápida

Dice dónde estaban el Sol, la Luna y los planetas (de Mercurio a Neptuno) en una fecha, en qué signo y en qué fase iba la Luna. Es astronomía: no hace lecturas astrológicas.

## ▶️ Usarlo en tu computador (Windows)

1. 📂 Abre la carpeta `efemerides`.
2. 🖱️ Doble clic en `index.html`: se abre en el navegador.
3. 📅 Escribe la fecha, elige el calendario (juliano o gregoriano) y pulsa calcular.

🔒 La fecha no sale de tu navegador: no se envía ni se guarda en ningún lado.

## 🧪 Probar que todo funciona

Necesitas Node 22 (<https://nodejs.org>) y PHP 8.1 o más. En una terminal, dentro de `efemerides`:

```
node --test "pruebas/js/*.test.js"
node herramientas/generar.js --comprobar
php php/pruebas/ejecutar.php
```

Si cambias `datos/estatico/modelo.json` o el cálculo de `js/nucleo/`, corre `node herramientas/generar.js` y guarda lo que cambie.

## 🌐 Subirlo al VPS

⚠️ **Faltante:** `vps-setup/` no tiene un paso para este proyecto (sus scripts son para la landing page y las apps PHP y Python). Dime el dominio y cómo quieres publicarlo, y lo documento.

Lo único que se sabe: la página es una carpeta de archivos estáticos. El port a PHP (`php/`) es para el lado del servidor y no hace falta para la página.

## 📚 Más detalle

- `README.md`: uso en JS y PHP, exactitud medida y decisiones.
- `00-CONTEXTO_IA.md`: para pasárselo a otra IA.
- `02-PENDIENTES.md`: lo que queda por hacer.
