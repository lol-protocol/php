# 📌 Pendientes de `personas-especiales/`

Salen del `README.md`, de `docs/INTEGRACION.md` y de `docs/FORMULARIO-Y-PANEL.md`.

## 🔴 Alta
1. 🧑 **Pregunta legal 36** de `PREGUNTAS-PARA-ABOGADO.md`: si mostrar «Persona viva» o «Persona privada» basta para que no se deduzca quién está excluido.

## 🟡 Media
2. **Conectar la coincidencia por apellido con el registro.** `Exclusion` guarda el id de la persona, no su apellido: hoy quien consulta tiene que pasar los apellidos.
3. **El bloqueo temporal no está en este módulo**, solo en `url-routing/`. Quien use la librería fuera del sitio tiene que resolverlo aparte.

## 🟢 Baja
4. **Parecidos que no se detectan:** «Müller» y «Mueller», «Sørensen» y «Sorensen». Detectarlos trae falsos positivos; se decide aparte.
