"""Validaciones comunes."""
import datetime
import re
import zodiaco
from generar_constantes import IDIOMAS
from generar_exportar import publicos


# Lo que lanza una revisión cuando los datos no tienen la forma que espera.
_DATOS_ROTOS = (ArithmeticError, AttributeError, LookupError, TypeError, ValueError)


def _revisar(donde, revision, *argumentos):
    """Los problemas que devuelve `revision(*argumentos)`; si los datos tienen una forma que la hace caerse, eso es el problema."""
    try:
        return revision(*argumentos)
    except _DATOS_ROTOS as e:
        return [f"{donde}: los datos no tienen la forma esperada ({type(e).__name__}: {e})"]


def _revisar_en(donde, revision, *argumentos):
    """_revisar() de una revisión que recibe el mismo `donde` como primer argumento."""
    return _revisar(donde, revision, donde, *argumentos)


def _claves_usadas(entradas_de, campo="rasgos"):
    """Las claves de glosario que usan las entradas que devuelve `entradas_de()`; ninguna si esos datos están rotos (lo dice su validador)."""
    try:
        return {clave for entrada in entradas_de() for clave in entrada[campo]}
    except _DATOS_ROTOS:
        return set()


def _errores_de_numeracion(donde, entradas, cuantos):
    """Que las entradas sean `cuantos` y lleven los números del 1 en adelante, en orden."""
    if [e.get("numero") for e in entradas] == list(range(1, cuantos + 1)):
        return []
    return [f"{donde}: tienen que ser {cuantos}, numerados del 1 al {cuantos} en orden"]


def _errores_de_estructura(donde, datos, tipos):
    """Problemas de la forma de un archivo de datos: las claves de `tipos` y ninguna más, cada una del tipo que dice."""
    if not isinstance(datos, dict) or set(datos) != set(tipos):
        return [f"{donde}: tiene que tener {', '.join(tipos)}, y nada más"]
    return [f"{donde}/{clave}: tiene que ser {'un objeto' if tipo is dict else 'una lista'}"
            for clave, tipo in tipos.items() if not isinstance(datos[clave], tipo)]


def _errores_de_campos(donde, entrada, obligatorios, opcionales=()):
    """Los campos que le faltan o le sobran a una entrada: uno mal escrito falla aquí en vez de quedar sin efecto."""
    mal = (set(obligatorios) - set(entrada)) | (set(entrada) - set(obligatorios) - set(opcionales))
    return [f"{donde}: faltan o sobran los campos {sorted(mal)}"] if mal else []


def _errores_de_ids(donde, entradas, patron=r"[a-z_]+"):
    """Problemas de los ids de una lista: cada uno con la forma de `patron` y ninguno repetido."""
    ids = [str(e.get("id")) if "id" in e else "" for e in entradas]
    errores = [f"{donde}: id no válido {i!r} (son minúsculas)" for i in ids if not re.fullmatch(patron, i)]
    return errores + [f"{donde}: ids repetidos {sorted({i for i in ids if ids.count(i) > 1})}"] * (len(set(ids)) != len(ids))


def _dias_del_anio(anio):
    """Los días (datetime.date) de un año, del 1 de enero al 31 de diciembre."""
    inicio = datetime.date(anio, 1, 1)
    return [inicio + datetime.timedelta(days=n) for n in range((datetime.date(anio + 1, 1, 1) - inicio).days)]


def _errores_de_cobertura(donde, rangos, que, sin_cubrir=()):
    """El primer día de un año bisiesto que no cae exactamente en uno de los `rangos` (o que cae en alguno, si está en `sin_cubrir`)."""
    for dia in _dias_del_anio(2024):
        clave = zodiaco._mes_dia(dia)
        veces = sum(zodiaco._en_rango(clave, desde, hasta) for desde, hasta in rangos)
        if veces != (0 if clave in sin_cubrir else 1):
            return [f"{donde}: el {zodiaco._dd_mm(clave)} cae en {veces} {que}"]
    return []


def _errores_de_sobrantes(donde, glosario, usadas, por_que):
    """Las claves de un glosario que ninguna entrada usa."""
    return [f"{donde}/{clave}: {por_que}" for clave in sorted(set(glosario) - usadas)]


def _fecha_valida(par):
    """Si [mes, día] es un día que existe (se prueba en 2024, bisiesto, para admitir el 29/02)."""
    try:
        mes, dia = par
        datetime.date(2024, mes, dia)
        return True
    except (TypeError, ValueError):
        return False


def _fecha_iso_valida(texto):
    if not isinstance(texto, str) or not re.fullmatch(r"\d{4}-\d{2}-\d{2}", texto):
        return False
    try:
        datetime.date.fromisoformat(texto)
    except ValueError:
        return False
    return True


def validar_changelog(texto, version):
    """Problemas de CHANGELOG.md respecto de la versión de los datos (lista vacía si está bien)."""
    entradas = re.findall(r"^## \[(\d+\.\d+\.\d+)\] - (\d{4}-\d{2}-\d{2})$", texto, re.MULTILINE)
    if not entradas:
        return ["CHANGELOG.md: no tiene ninguna entrada «## [X.Y.Z] - AAAA-MM-DD»"]
    errores = []
    if entradas[0][0] != version:
        errores.append(f"CHANGELOG.md: la entrada más reciente es {entradas[0][0]} y datos/signos.json dice {version}")
    versiones = [tuple(map(int, v.split("."))) for v, _ in entradas]
    if versiones != sorted(versiones, reverse=True) or len(set(versiones)) != len(versiones):
        errores.append("CHANGELOG.md: las versiones tienen que ir de la más nueva a la más vieja, sin repetir")
    for _, fecha in entradas:
        if not _fecha_iso_valida(fecha):
            errores.append(f"CHANGELOG.md: la fecha {fecha} no existe")
    return errores


def _errores_de_idiomas(donde, por_idioma):
    """Que un bloque tenga una entrada por cada uno de los 30 idiomas, y ninguna más."""
    return [] if set(por_idioma) == set(IDIOMAS) else [f"{donde}: no tiene exactamente los {len(IDIOMAS)} idiomas"]


def _errores_de_traducciones(donde, por_idioma, permite_espacios=False):
    """Problemas de un texto traducido: tiene que estar en los 30 idiomas, sin textos vacíos (ni con espacios de más)."""
    errores = _errores_de_idiomas(donde, por_idioma)
    for codigo, texto in por_idioma.items():
        if not isinstance(texto, str) or not texto.strip() or (texto != texto.strip() and not permite_espacios):
            errores.append(f"{donde}/{codigo}: texto vacío o con espacios de más")
    return errores


def _errores_de_terminos(donde, terminos, esperados):
    """Problemas de un bloque de términos traducidos: las claves que tiene que haber, cada una en los 30 idiomas.

    El separador de las listas sí puede llevar un espacio al final («, »).
    """
    errores = []
    if set(terminos) != set(esperados):
        errores.append(f"{donde}: faltan o sobran {sorted(set(esperados) ^ set(terminos))}")
    for clave, por_idioma in terminos.items():
        errores += _errores_de_traducciones(f"{donde}/{clave}", por_idioma, permite_espacios=(clave == "separador"))
    return errores


def _errores_de_glosario(donde, glosario):
    """Problemas de un glosario de conceptos: claves en minúsculas y cada una traducida a los 30 idiomas."""
    errores = []
    for clave, por_idioma in glosario.items():
        if not re.fullmatch(r"[a-z_]+", clave):
            errores.append(f"{donde}/{clave}: la clave son minúsculas y guiones bajos")
        errores += _errores_de_traducciones(f"{donde}/{clave}", por_idioma)
    return errores


def _errores_de_palabras_repetidas(donde, claves, glosario):
    """Idiomas en los que dos claves de una misma ficha se traducen igual (la ficha diría la palabra dos veces)."""
    errores = []
    for codigo in IDIOMAS:
        vistas = {}
        for clave in claves:
            texto = glosario.get(clave, {}).get(codigo, "").strip().lower()
            if texto and texto in vistas:
                errores.append(f"{donde}: {vistas[texto]!r} y {clave!r} se dicen igual en {codigo} ({texto!r})")
            vistas.setdefault(texto, clave)
    return errores


def _errores_de_ficha(donde, claves, glosario, plural, singular, ausente):
    """Problemas de la lista de conceptos de una ficha (de 1 a 5, sin repetir, todos en el glosario, ninguno que se diga igual)."""
    errores = []
    if not 1 <= len(claves) <= 5 or len(set(claves)) != len(claves):
        errores.append(f"{donde}: de 1 a 5 {plural}, sin repetir")
    for clave in claves:
        if clave not in glosario:
            errores.append(f"{donde}: {singular} {clave!r} no está en {ausente}")
    return errores + _errores_de_palabras_repetidas(donde, claves, glosario)


__all__ = publicos(globals())
