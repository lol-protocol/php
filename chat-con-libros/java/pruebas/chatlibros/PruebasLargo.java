package chatlibros;

import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

import static chatlibros.EjecutarPruebas.*;

/** Parte de EjecutarPruebas: la búsqueda de libro largo (ventanas, título del capítulo, dos pasos y cobertura) contra pruebas/datos/vectores-largo.tsv. */
final class PruebasLargo {
    private PruebasLargo() {
    }

    static String huella(String texto) throws Exception {
        StringBuilder hex = new StringBuilder();
        for (byte b : MessageDigest.getInstance("MD5").digest(texto.getBytes(StandardCharsets.UTF_8))) {
            hex.append(String.format("%02x", b));
        }
        return hex.toString();
    }

    /** El mismo libro con todos los párrafos de cada capítulo en uno solo (igual que GeneradorDeVectores::unirPorCapitulo). */
    static Libro unirPorCapitulo(Libro libro) {
        Map<String, String> porCapitulo = new LinkedHashMap<>();
        for (Pasaje p : libro.pasajes()) {
            porCapitulo.merge(p.capitulo(), p.texto(), (a, b) -> a + " " + b);
        }
        List<Pasaje> pasajes = new ArrayList<>();
        porCapitulo.forEach((capitulo, texto) -> pasajes.add(new Pasaje(capitulo, texto)));
        return new Libro(libro.titulo(), libro.autor(), pasajes, libro.idioma());
    }

    static void vectoresLargo() throws Exception {
        int oraciones = 0;
        int preguntas = 0;
        Map<String, Conversador> conversadores = new HashMap<>();
        for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/vectores-largo.tsv"))) {
            if (c[0].equals("@oraciones")) {
                oraciones++;
                String obtenidas = String.join("‖", Ventanas.oraciones(c[1]));
                comprobar("oraciones de «" + c[1].substring(0, Math.min(25, c[1].length())) + "…»", obtenidas.equals(c[2]), "obtuve «" + obtenidas + "»");
            } else if (c[0].equals("@libro")) {
                Libro l = unirPorCapitulo(Libro.desdeArchivo(raiz.resolve(c[1])));
                AjustesDeBusqueda ajustes = AjustesDeBusqueda.largo(l.perfil().esCjk());
                List<Pasaje> unidades = Ventanas.partir(l.pasajes(), ajustes.ventana(), ajustes.solape(), ajustes.corto());
                String huella = huella(String.join("\n", unidades.stream().map(Pasaje::texto).toList()));
                comprobar(c[1] + ": " + c[2] + " unidades, con la misma huella", unidades.size() == Integer.parseInt(c[2]) && huella.equals(c[3]), unidades.size() + " " + huella);
                conversadores.put(c[1], new Conversador(l, Sinonimos.paraLibro(l, raiz.resolve(c[1])), ajustes));
            } else {
                preguntas++;
                List<String> esperadas = new ArrayList<>();
                for (int k = 0; k < Integer.parseInt(c[3]); k++) {
                    esperadas.add(c[4 + 3 * k] + "|" + c[5 + 3 * k] + "|" + c[6 + 3 * k]);
                }
                List<String> obtenidas = new ArrayList<>();
                for (Conversador.Cita cita : conversadores.get(c[1]).pasajesPara(c[2], Conversador.MAX_CITAS)) {
                    obtenidas.add(cita.capitulo() + "|" + String.format(Locale.ROOT, "%.6f", cita.puntaje()) + "|" + huella(cita.texto()));
                }
                if (!esperadas.equals(obtenidas)) {
                    comprobar(c[1] + " «" + c[2] + "»", false, "esperaba " + esperadas + ", obtuve " + obtenidas);
                }
            }
        }
        comprobar("las " + oraciones + " frases se parten en las mismas oraciones", oraciones == 20, String.valueOf(oraciones));
        comprobar("las " + preguntas + " preguntas de libro largo dan las mismas citas, capítulos y puntajes", preguntas == 64, String.valueOf(preguntas));
    }

    /** Preguntas que siguen a otra: las mismas que PHP (pruebas/datos/vectores-seguimiento.tsv). */
    static void seguimiento() throws Exception {
        Map<String, Seguimiento> seguimientos = new HashMap<>();
        int preguntas = 0;
        for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/vectores-seguimiento.tsv"))) {
            preguntas++;
            if (!seguimientos.containsKey(c[0])) {
                Libro l = Libro.desdeArchivo(raiz.resolve(c[0]));
                seguimientos.put(c[0], new Seguimiento(new Conversador(l, Sinonimos.paraLibro(l, raiz.resolve(c[0])))));
            }
            List<String> obtenido = new ArrayList<>(List.of(c[0], c[1], c[2], seguimientos.get(c[0]).sigue(c[2]) ? "1" : "0"));
            for (Conversador.Cita cita : seguimientos.get(c[0]).pasajes(c[2], c[1])) {
                obtenido.add(cita.capitulo());
                obtenido.add(huella(cita.texto()));
            }
            comprobar("«" + c[1] + "» y «" + c[2] + "»", obtenido.equals(List.of(c)), obtenido.toString());
        }
        comprobar("hay preguntas de seguimiento que comparar", preguntas > 0);
    }

    /** Lo mismo que la sección «Reordenamiento por proximidad» de pruebas/secciones/17-cobertura.php. */
    static void proximidad() {
        Indice indice = new Indice(List.of(
            List.of("alfa", "uno", "dos", "tres", "cuatro", "beta"),
            List.of("alfa", "beta", "uno", "dos", "tres", "cuatro"),
            List.of("alfa", "uno", "dos", "tres", "cuatro", "cinco")));
        List<String> consulta = List.of("alfa", "beta");
        List<List<String>> ideas = List.of(List.of("alfa"), List.of("beta"));
        List<Indice.Resultado> porCoseno = indice.buscar(consulta, 3);
        comprobar("sin reordenar, empatan y gana el primer pasaje", porCoseno.get(0).pasaje() == 0);
        List<Indice.Resultado> reordenados = indice.reordenarPorProximidad(porCoseno, ideas, 3.0);
        comprobar("por proximidad, gana el pasaje con las palabras pegadas", reordenados.get(0).pasaje() == 1 && reordenados.get(1).pasaje() == 0);
        double sola = 0.0;
        double antes = 0.0;
        for (Indice.Resultado r : reordenados) {
            sola += r.pasaje() == 2 ? r.puntaje() : 0.0;
        }
        for (Indice.Resultado r : porCoseno) {
            antes += r.pasaje() == 2 ? r.puntaje() : 0.0;
        }
        comprobar("un pasaje con una sola palabra de la pregunta conserva su puntaje", Math.abs(sola - antes) < 1e-12);
        comprobar("con peso 0 no cambia nada", indice.reordenarPorProximidad(porCoseno, ideas, 0.0) == porCoseno);
        Indice repetida = new Indice(List.of(List.of("alfa", "alfa", "alfa", "beta"), List.of("alfa", "x", "x", "beta")));
        List<Indice.Resultado> dos = repetida.reordenarPorProximidad(List.of(new Indice.Resultado(0, 1.0), new Indice.Resultado(1, 1.0)), ideas, 1.0);
        comprobar("una palabra repetida no cuenta como dos", dos.get(0).pasaje() == 0 && dos.get(1).pasaje() == 1);
    }
}
