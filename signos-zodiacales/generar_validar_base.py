"""Validaciones comunes de la forma de los datos: campos, ids, numeración, fechas y cobertura del año."""
import datetime
import re
import zodiaco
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
    repetidos = sorted({i for i in ids if ids.count(i) > 1})
    return errores + ([f"{donde}: ids repetidos {repetidos}"] if repetidos else [])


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


def _errores_de_orden(donde, rangos):
    """Los `rangos` que no empiezan el día siguiente al final del anterior: hay cálculos y numeraciones que dependen de su orden."""
    return [f"{donde}: el que empieza el {zodiaco._dd_mm(desde)} no sigue al anterior (el orden importa)"
            for (_, hasta), (desde, _) in zip(rangos, rangos[1:])
            if (zodiaco._dia_del_anio(desde) - zodiaco._dia_del_anio(hasta)) % 365 != 1]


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


__all__ = publicos(globals())
