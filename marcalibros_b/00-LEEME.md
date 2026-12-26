# 🔖 marcalibros_b · guía rápida

Marcadores de lectura **verticales** (200×1400) por movimiento literario, autor y obra.

## 👀 Solo quiero verlos
- 🖼️ Unas muestras: `datos/generados/muestras/`
- 📦 Todos: en GitHub, *Actions* → el workflow de marcalibros_b → artefacto `marcalibros-catalogo`
- ✏️ El editor: abre `editor/index.html` en el navegador

## 🪟 Generarlos en tu PC (Windows)
1. 🐍 Instala Python 3.13 y Chrome o Chromium.
2. 💻 En PowerShell, dentro de `marcalibros_b\`:
   - `pip install -r generator/requirements.txt -r generator/requirements-dev.txt`
   - `$env:CHROMIUM = "<<COMPLETAR_RUTA_DE_CHROME>>"`
   - `python generator/bin/construir.py --movimiento romanticismo`
3. 📂 Salen en `salida/`, que no se sube a git.

⚠️ No hay constancia de que se haya probado en Windows: la CI corre en Linux. Si algo falla, usa WSL.

## 🐧 En Ubuntu o WSL
Antes del `pip install`, dentro de `marcalibros_b/`:
- `sudo apt install python3-venv`
- `python3 -m venv ~/.venv-marcalibros`
- `. ~/.venv-marcalibros/bin/activate`

## 🖥️ Al VPS
❌ **FALTANTE:** no hay un despliegue descrito. El editor es una página estática: `python generator/bin/editor_datos.py --empaquetar` la deja en un solo archivo, `salida/editor/index.html`.

## 📚 Más
`README.md`, `docs/PLAN.md` (decisiones), `docs/REVISION-DUDAS.md` (lo que hay que verificar), `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
