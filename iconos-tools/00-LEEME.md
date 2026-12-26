# 🧩 iconos-tools · guía rápida

Dibuja y revisa los tres sets de iconos del repositorio: `iconos-genealogia/`, `iconos-biblioteca/` e `iconos-pos/`.

## 👀 Solo quiero verlos
Abre `galeria-iconos.html`, en la raíz del repositorio.

## 🪟 Cambiar un icono (Windows)
1. 🐍 Instala Python 3.10 o más.
2. ✏️ Cambia su definición en `genealogia/`, `biblioteca/` o `pos.py`. **Nunca edites los SVG a mano:** se generan.
3. 💻 Desde la raíz del repositorio:
   - `python iconos-tools/build.py` dibuja todo de nuevo.
   - `python iconos-tools/validate.py` revisa las reglas.
4. 🔍 Para buscar iconos demasiado parecidos: `pip install -r iconos-tools/requirements.txt` y `python iconos-tools/similares.py`

## 🖥️ Al VPS
No se despliega: cada proyecto usa los SVG que necesita.

## 📚 Más
`README.md` (reglas y cómo añadir un set), el `README.md` de cada set, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
