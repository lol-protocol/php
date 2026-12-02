package chatlibros;

import java.nio.file.Path;

/** Dónde están los archivos de datos (datos/idiomas, datos/plegado.tsv…): la carpeta «datos» del proyecto. */
final class Datos {
    private Datos() {
    }

    /** Por defecto, «datos» desde la carpeta de trabajo; con -Dchatlibros.datos=ruta se cambia. */
    static Path carpeta() {
        return Path.of(System.getProperty("chatlibros.datos", "datos"));
    }
}
