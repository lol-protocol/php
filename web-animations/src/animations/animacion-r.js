// La lluvia de código: columnas de caracteres que caen por toda la ventana, cada una a su velocidad.
const fondo = document.querySelector('.matrix-bg');

if (!fondo) {
    console.error('Matrix container not found');
    throw new Error('Animation setup failed: .matrix-bg not found');
}

const CARACTERES = '0123456789アイウエオカキクケコサシスセソタチツテトナニヌネノ';
const ANCHO_DE_COLUMNA = 24; // px: los caracteres miden 18 y no se pisan
const COLUMNAS = Math.ceil(window.innerWidth / ANCHO_DE_COLUMNA);

for (let i = 0; i < COLUMNAS; i++) {
    const columna = createDiv('matrix-char fall');
    const largo = 8 + Math.floor(Math.random() * 13);
    columna.textContent = Array.from({ length: largo },
        () => CARACTERES[Math.floor(Math.random() * CARACTERES.length)]).join('\n');
    // En porcentaje: siguen repartidas si cambia el ancho de la ventana.
    columna.style.left = (i / COLUMNAS) * 100 + '%';
    const segundos = Effects.randomDuration(4, 10);
    columna.style.animationDuration = segundos + 's';
    // Retraso negativo: cada columna empieza a mitad de su caída, y la pantalla no arranca vacía.
    columna.style.animationDelay = -Effects.randomDelay(0, segundos) + 's';
    fondo.appendChild(columna);
}

const toggle = new AnimationToggle('.matrix-char');
