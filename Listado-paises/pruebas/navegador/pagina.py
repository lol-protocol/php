"""Manejo de la página de vista.html con Playwright."""


class Pagina:
    def __init__(self, pagina):
        self.p = pagina

    def titulos(self):
        return self.p.locator("#tabla thead button").all_text_contents()

    def filas(self):
        return self.p.locator("#tabla tbody tr").count()

    def codigos(self):
        return self.p.eval_on_selector_all("#tabla tbody tr", "trs => trs.map(t => t.dataset.codigo)")

    def nombres(self):
        return self.p.eval_on_selector_all("#tabla tbody tr .nombre", "els => els.map(e => e.textContent)")

    def columna(self, indice):
        return self.p.eval_on_selector_all(
            "#tabla tbody tr", "(trs, i) => trs.map(t => t.children[i < 0 ? t.children.length + i : i]"
            ".textContent.trim())", indice)

    def escribir(self, selector, texto):
        self.p.fill(selector, texto)
        self.p.dispatch_event(selector, "input")

    def marcar(self, selector, valor):
        self.p.set_checked(selector, valor)
        self.p.dispatch_event(selector, "input")

    def region(self, valor):
        self.p.select_option("#region", valor)
        self.p.dispatch_event("#region", "input")

    def modo(self, valor):
        self.p.click(f'label[for="modo-{valor}"]')

    def escenario(self, i):
        self.p.select_option("#escenario", str(i))

    def boton(self, clave):
        """El selector del botón que ordena por esa columna."""
        return f'#tabla thead button[data-clave="{clave}"]'

    def ordenar_por(self, clave):
        self.p.click(self.boton(clave))

    def tocar(self, codigo):
        """Un clic en el país, en el mapa."""
        self.p.locator(f'svg [data-codigo="{codigo}"]').first.dispatch_event("click")

    def resumen(self):
        return self.p.inner_text("#resumen")

    def restablecer(self):
        self.modo("gen")
        self.escribir("#buscar", "")
        self.region("")
        self.marcar("#ver-excluidos", True)
        self.marcar("#solo-desvios", False)
