# Pendientes · efemerides

## 🔴 Alta

- Decidir cómo se publica la página (hoy no hay despliegue documentado). Ver `00-LEEME.md`.

## 🟡 Media

- Integración con `astros-3d/`: dónde se introduce la fecha y cómo se muestran las posiciones sobre los astros.
- Nombres de los astros en los 30 idiomas de `signos-zodiacales/`: no empezar sin decidir quién los revisa.

## 🟢 Baja

- Posibles ampliaciones, solo si se piden: calendario lunar, marcas de movimiento retrógrado, tabla de la adopción del gregoriano por país, eclipses, otras ayanamsas. Ascendente y casas tocan datos de la persona: preguntar antes.
- Archivos algo sobre 100 líneas: `js/nucleo/calendario.js`, `php/src/Nucleo/Calendario.php`, `php/src/Nucleo/Planetas.php` y la fachada `php/src/Efemerides.php` (casi todo comentarios).

## ✅ Decidido

- Privacidad (confirmada por la persona a cargo): el port a PHP solo corre del lado del servidor (personas fallecidas) y las fechas de personas vivas se calculan solo en el navegador.
