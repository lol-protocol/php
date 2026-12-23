// Lo que comparten build-common.js y build-common-css.js: unir los módulos de src/helpers/common/ en el
// archivo único que cargan las 36 animaciones, o (con --comprobar) fallar si el committeado no está al día.

import { readFileSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const helpers = join(dirname(fileURLToPath(import.meta.url)), '..', 'src', 'helpers');

/** nombre: archivo que se arma dentro de src/helpers/. script: el de bin/ que lo arma, para el aviso. */
export function armarComun({ nombre, script, modulos, cabecera = '' }) {
    const destino = join(helpers, nombre);
    const ruta = `src/helpers/${nombre}`;
    const partes = modulos.map(modulo => readFileSync(join(helpers, 'common', modulo), 'utf8').trimEnd());
    const contenido = cabecera + partes.join('\n\n') + '\n';

    if (!process.argv.includes('--comprobar')) {
        writeFileSync(destino, contenido);
        console.log(`${ruta}: ${modulos.length} módulos`);
        return;
    }
    if (!existsSync(destino) || readFileSync(destino, 'utf8') !== contenido) {
        console.log(`${ruta} no está al día: corre node bin/${script}`);
        process.exit(1);
    }
    console.log(`${ruta} al día`);
}
