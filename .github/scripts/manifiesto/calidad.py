"""La nota de calidad de un archivo y las marcas (emojis) que la explican. La fórmula es esta y solo esta.

Solo el código recibe nota; los datos y los documentos no. Se parte de 100 y se resta:
  -40  error de sintaxis             -20  más de 100 líneas de código (módulo demasiado grande)
  -25  ningún archivo de pruebas lo nombra   -10  menos de 30 líneas de código (módulo diminuto)
  -15  30 líneas de código o más y ni un comentario   -15  datos escritos en duro   -10  trae emojis
Las pruebas no se puntúan por cubrirse a sí mismas (no se les resta lo de «pruebas»).
"""
MIN_LINEAS, MAX_LINEAS = 30, 100

LEYENDA = {
    '💬': 'tiene comentarios', '🗃️': 'datos escritos en duro', '🧪': 'lo nombra alguna prueba (o es una prueba)',
    '📏': f'fuera de {MIN_LINEAS} a {MAX_LINEAS} líneas de código', '🔣': 'trae emojis', '⚠️': 'error de sintaxis',
    '📄': 'dato o documento (sin nota)',
}


def nota(es_codigo, codigo, comentarios, pruebas, sintaxis, duro, emojis):
    if not es_codigo:
        return ''
    n = 100
    if sintaxis == 'error':
        n -= 40
    if codigo > MAX_LINEAS:
        n -= 20
    elif codigo < MIN_LINEAS:
        n -= 10
    if pruebas == 'no':
        n -= 25
    if comentarios == 0 and codigo >= MIN_LINEAS:
        n -= 15
    if duro:
        n -= 15
    if emojis:
        n -= 10
    return str(max(0, n))


def marcas(es_codigo, codigo, comentarios, pruebas, sintaxis, duro, emojis):
    m = []
    if not es_codigo:
        return '📄' + ('🔣' if emojis else '')
    if comentarios:
        m.append('💬')
    if duro:
        m.append('🗃️')
    if pruebas in ('sí', 'es prueba'):
        m.append('🧪')
    if codigo > MAX_LINEAS or codigo < MIN_LINEAS:
        m.append('📏')
    if emojis:
        m.append('🔣')
    if sintaxis == 'error':
        m.append('⚠️')
    return ''.join(m)
