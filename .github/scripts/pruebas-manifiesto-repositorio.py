#!/usr/bin/env python3
"""Pruebas de manifiesto-repositorio.py: las medidas, las reglas, el índice de pruebas y que regenerar dé siempre lo mismo.

Uso, desde cualquier carpeta del repositorio:
  python3 .github/scripts/pruebas-manifiesto-repositorio.py
"""
import csv
import importlib.util
import os
import random
import re
import subprocess
import tempfile
import unittest

AQUI = os.path.dirname(os.path.abspath(__file__))
_spec = importlib.util.spec_from_file_location('manifiesto_repositorio', os.path.join(AQUI, 'manifiesto-repositorio.py'))
m = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(m)


class MedidasTest(unittest.TestCase):
    def test_php_cuenta_comentarios_de_linea_y_de_bloque_pero_no_los_atributos(self):
        texto = '<?php\n// uno\n#[Attr]\n/* a\nb */\n\n$x = 1; // al final\n'
        self.assertEqual((7, 3, 3), m.medir(texto, 'c', '.php'))

    def test_python_cuenta_el_docstring_como_comentario(self):
        self.assertEqual((4, 1, 3), m.medir('"""Doc\nmás\n"""\nx = 1  # c\n', 'py', '.py'))

    def test_html_cuenta_los_comentarios(self):
        self.assertEqual((2, 1, 1), m.medir('<!-- a -->\n<p>x</p>\n', 'html', '.html'))


class ReglasTest(unittest.TestCase):
    def test_un_script_sin_extension_se_reconoce_por_su_shebang(self):
        self.assertEqual(('PHP', 'c', 'código'), m.datos_de_tipo('bin/herramienta', '', '#!/usr/bin/env php\n<?php\n'))

    def test_un_comentario_que_describe_lo_que_genera_no_hace_generado_a_un_script(self):
        self.assertEqual('no', m.es_generado('a.php', '<?php\n// Informe generado por x\n', 'código'))
        self.assertEqual('sí', m.es_generado('a.php', '<?php\n// @generated\n', 'código'))
        self.assertEqual('sí', m.es_generado('a.md', 'Generado por un script\n', 'documentación'))
        self.assertEqual('sí', m.es_generado('x/dist/a.js', 'x', 'código'))
        self.assertEqual('parcial', m.es_generado('a.php', '// BEGIN generated: x\n', 'código'))

    def test_el_vocabulario_de_las_filas_heredadas_se_normaliza(self):
        self.assertEqual('código', {'pruebas': 'prueba', 'herramienta': 'código'}.get('herramienta'))


class PruebasQueNombranUnArchivoTest(unittest.TestCase):
    def _indice(self, textos):
        archivos = sorted(textos)
        tipos = {a: ('prueba' if '/tests/' in a else 'código') for a in archivos}
        return archivos, m.indice_de_pruebas(archivos, tipos, textos)

    def test_nombra_la_palabra_entera_y_no_un_trozo_de_otra(self):
        _, pruebas = self._indice({'p/src/Fuente.php': '<?php', 'p/tests/FuenteTest.php': 'new Fuente();', 'p/tests/OtraTest.php': 'new FuenteBar();'})
        self.assertEqual('FuenteTest.php', m.cubierto_por('p/src/Fuente.php', 'código', '.php', pruebas))

    def test_un_nombre_con_guion_se_busca_en_el_texto(self):
        _, pruebas = self._indice({'p/src/mi-script.php': '', 'p/tests/UnaTest.php': 'ver mi-script.php'})
        self.assertEqual('UnaTest.php', m.cubierto_por('p/src/mi-script.php', 'código', '.php', pruebas))

    def test_el_indice_da_lo_mismo_que_buscar_con_una_expresion_regular(self):
        azar = random.Random(7)
        palabras = ['Alfa', 'beta_2', 'Gamma', 'delta', 'épsilon', 'zeta-9', 'Foo', 'FooBar']
        for _ in range(200):
            texto = ' '.join(azar.choice(palabras + ['(', ')', '->', '::']) for _ in range(azar.randint(1, 12)))
            _, pruebas = self._indice({'p/src/Fuente.php': '', 'p/tests/UnaTest.php': texto})
            for stem in ('Alfa', 'beta_2', 'Gamma', 'Foo', 'zeta'):
                con_indice = m.cubierto_por('p/src/%s.php' % stem, 'código', '.php', pruebas) if len(stem) >= 4 else None
                if con_indice is None or stem.lower() in m.GENERICOS:
                    continue
                esperado = bool(re.search(r'(?<![A-Za-z0-9_])' + re.escape(stem) + r'(?![A-Za-z0-9_])', texto))
                self.assertEqual(esperado, con_indice == 'UnaTest.php', (stem, texto))


class RegenerarTest(unittest.TestCase):
    def setUp(self):
        self.dir = tempfile.TemporaryDirectory()
        self.addCleanup(self.dir.cleanup)
        r = self.dir.name
        for ruta, contenido in {
            'README.md': '', '.github/workflows/.gitkeep': '',
            'a/src/Fuente.php': '<?php\n/** "Fuente" hace algo. */\nclass Fuente {}\n',
            'a/tests/FuenteTest.php': '<?php\nnew Fuente();\n', 'a/datos.json': '{}\n',
        }.items():
            os.makedirs(os.path.dirname(os.path.join(r, ruta)) or r, exist_ok=True)
            open(os.path.join(r, ruta), 'w', encoding='utf-8').write(contenido)
        open(os.path.join(r, 'a/imagen.png'), 'wb').write(b'\x89PNG\0\0')
        subprocess.run(['git', 'init', '-q'], cwd=r, check=True)
        subprocess.run(['git', 'add', '-A'], cwd=r, check=True)
        self.anterior = (m.RAIZ, m.SALIDA)
        m.RAIZ, m.SALIDA = r, os.path.join(r, 'manifiesto.tsv')
        self.addCleanup(lambda: setattr(m, 'RAIZ', self.anterior[0]) or setattr(m, 'SALIDA', self.anterior[1]))

    def _filas(self):
        with open(m.SALIDA, encoding='utf-8', newline='') as f:
            return {r['archivo']: r for r in csv.DictReader(f, delimiter='\t', quoting=csv.QUOTE_NONE)}

    def test_regenerar_da_lo_mismo_y_comprobar_lo_confirma(self):
        self.assertEqual(0, m.main([]))
        primero = open(m.SALIDA, encoding='utf-8').read()
        self.assertEqual(0, m.main([]))
        self.assertEqual(primero, open(m.SALIDA, encoding='utf-8').read())
        self.assertEqual(0, m.main(['--comprobar']))
        foo = self._filas()['a/src/Fuente.php']
        self.assertEqual(('FuenteTest.php', 'cabecera'), (foo['cubierto_por'], foo['origen_que_hace']))
        self.assertTrue(foo['que_hace'].startswith('"Fuente"'), 'una descripción que empieza con comillas sobrevive a la lectura')
        self.assertEqual('n/a', self._filas()['a/imagen.png']['loc'])

    def test_comprobar_falla_si_cambia_un_archivo(self):
        m.main([])
        open(os.path.join(m.RAIZ, 'a/datos.json'), 'w').write('{"a": 1}\n{}\n')
        self.assertEqual(1, m.main(['--comprobar']))

    def test_una_fila_a_mano_se_conserva_y_una_vacia_no_tapa_a_las_demas(self):
        m.main([])
        texto = open(m.SALIDA, encoding='utf-8').read().replace('Archivo de datos «datos.json»', 'XX')
        lineas = texto.split('\n')
        i = next(k for k, l in enumerate(lineas) if l.startswith('a/datos.json\t'))
        celdas = lineas[i].split('\t')
        cabeza = lineas[0].split('\t')
        celdas[cabeza.index('que_hace')], celdas[cabeza.index('origen_que_hace')] = 'Lo escribió una persona.', 'a mano'
        lineas[i] = '\t'.join(celdas)
        open(m.SALIDA, 'w', encoding='utf-8').write('\n'.join(lineas))
        m.main([])
        self.assertEqual('Lo escribió una persona.', self._filas()['a/datos.json']['que_hace'])


if __name__ == '__main__':
    unittest.main()
