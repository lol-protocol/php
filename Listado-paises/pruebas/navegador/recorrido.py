"""El recorrido completo de vista.html en una ventana: junta las comprobaciones y devuelve los problemas."""
from pruebas.navegador.comprobaciones import (
    comprobar_busqueda_y_region, comprobar_carga, comprobar_cifras, comprobar_encabezado_fijo, comprobar_escenarios,
    comprobar_motivo, comprobar_orden, comprobar_textos_del_escenario, comprobar_tooltip, comprobar_volver_atras)
from pruebas.navegador.pagina import Pagina

COMPROBACIONES = (comprobar_carga, comprobar_cifras, comprobar_orden, comprobar_busqueda_y_region, comprobar_escenarios,
                  comprobar_textos_del_escenario, comprobar_motivo, comprobar_encabezado_fijo, comprobar_tooltip,
                  comprobar_volver_atras)


def recorrer(pagina, esperado, tamanio):
    """Lista de problemas encontrados (vacía si está bien)."""
    problemas = []

    def exigir(condicion, mensaje):
        if not condicion:
            problemas.append(f"[{tamanio}] {mensaje}")

    manejador = Pagina(pagina)
    for comprobar in COMPROBACIONES:
        comprobar(pagina, manejador, esperado, exigir)
    return problemas
