// La lluvia de código: columnas de caracteres que caen por toda la ventana, cada una a su velocidad.
const fondo = requireElement('.matrix-bg');

const CARACTERES = '0123456789アイウエオカキクケコサシスセソタチツテトナニヌネノ';
const ANCHO_DE_COLUMNA = 24; // px: los caracteres miden 18 y no se pisan

function crearColumna(i, total) {
    const columna = createDiv('matrix-char fall');
    const largo = 8 + Math.floor(Math.random() * 13);
    columna.textContent = Array.from({ length: largo },
        () => CARACTERES[Math.floor(Math.random() * CARACTERES.length)]).join('\n');
    // En porcentaje: siguen repartidas si cambia el ancho de la ventana.
    columna.style.left = (i / total) * 100 + '%';
    const segundos = Effects.randomBetween(4, 10);
    columna.style.animationDuration = segundos + 's';
    // Retraso negativo: cada columna empieza a mitad de su caída, y la pantalla no arranca vacía.
    columna.style.animationDelay = -Effects.randomBetween(0, segundos) + 's';
    return columna;
}

// Tantas columnas como quepan: al girar un teléfono se rehacen, o se pisarían (o quedarían ralas).
function llover() {
    const total = Math.ceil(window.innerWidth / ANCHO_DE_COLUMNA);
    if (total === fondo.childElementCount) return;
    fondo.replaceChildren(...Array.from({ length: total }, (_, i) => crearColumna(i, total)));
}

llover();
window.addEventListener('resize', llover);

const toggle = new AnimationToggle('.matrix-char');
