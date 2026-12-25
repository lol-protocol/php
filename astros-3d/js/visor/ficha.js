/*
 * La ficha de un astro (nombre, categoría y sus datos) y la lista de astros para elegir. Es la parte del visor
 * que arma elementos del DOM; el texto sale de js/visor/formato-ficha.js. Solo navegador (AstrosVisor.ficha).
 */
(function (raiz) {
  'use strict';

  const F = raiz.AstrosVisor.formatoFicha;

  // El texto y el idioma de un nombre. dir=auto: el árabe, el hebreo, el persa y el urdu van de derecha a izquierda.
  function ponerNombre(elemento, nombre) {
    elemento.textContent = nombre.texto;
    elemento.lang = nombre.lang;
    elemento.dir = 'auto';
  }

  // Crea un elemento dentro de `padre`, con su texto si lo lleva.
  function agregar(padre, etiqueta, texto) {
    const elemento = document.createElement(etiqueta);
    if (texto !== undefined) elemento.textContent = texto;
    padre.appendChild(elemento);
    return elemento;
  }

  // `nombre` es { texto, lang }: el del astro en el idioma elegido. El resto de la ficha está en español.
  function mostrarFicha(ficha, canvas, a, astros, nombre) {
    const dl = document.createElement('dl');
    for (const [etiqueta, valor] of F.filasFicha(a, astros)) {
      agregar(dl, 'dt', etiqueta);
      agregar(dl, 'dd', valor);
    }
    ficha.replaceChildren();
    // El nombre accesible del lienzo dice qué astro se ve, igual que la ficha.
    canvas.setAttribute('aria-label', 'Vista 3D de ' + a.nombre);
    ponerNombre(agregar(ficha, 'h2'), nombre);
    agregar(ficha, 'p', F.ETIQUETA_CATEGORIA[a.categoria] + (nombre.texto === a.nombre ? '' : ' (en español, ' + a.nombre + ')')).className = 'categoria';
    ficha.appendChild(dl);
    const hoy = raiz.AstrosVisor.hoy.lineaDeAhora(a.id);
    if (hoy) agregar(ficha, 'p', hoy).className = 'hoy';
    const enlace = raiz.AstrosVisor.enlaces.enlaceAEfemerides(a);
    if (enlace) {
      agregar(agregar(ficha, 'p'), 'a', enlace.texto).href = enlace.href;
    }
  }

  // Un botón por astro, en tres grupos. `alElegir(id)` se llama al pulsar uno.
  function construirLista(lista, astros, alElegir) {
    const grupos = [
      { titulo: 'Planetas y planetas enanos', astros: astros.filter(a => a.categoria === 'planeta') },
      { titulo: 'Lunas', astros: astros.filter(a => a.categoria === 'luna') },
      { titulo: 'Soles (estrellas)', astros: astros.filter(a => a.categoria === 'sol') }
    ];
    for (const g of grupos) {
      const sec = document.createElement('section');
      agregar(sec, 'h2', g.titulo);
      for (const a of g.astros) {
        const b = document.createElement('button');
        b.type = 'button';
        b.dataset.id = a.id;
        if (a.categoria === 'sol') {
          const punto = agregar(b, 'span');
          punto.className = 'punto';
          punto.setAttribute('aria-hidden', 'true');
          punto.style.background = a.textura.color || '#ffffff';
        }
        agregar(b, 'span').className = 'nombre';
        b.setAttribute('aria-pressed', 'false');
        b.addEventListener('click', () => alElegir(a.id));
        sec.appendChild(b);
      }
      lista.appendChild(sec);
    }
  }

  // Escribe el nombre de cada botón; `nombreDe(id)` da { texto, lang }.
  function nombrarLista(lista, nombreDe) {
    for (const b of lista.querySelectorAll('button[data-id]')) ponerNombre(b.querySelector('.nombre'), nombreDe(b.dataset.id));
  }

  // Las opciones del selector de idioma, cada una con el nombre del idioma en ese idioma.
  function llenarIdiomas(selector, idiomas) {
    for (const [codigo, nombre] of Object.entries(idiomas)) {
      const o = agregar(selector, 'option', nombre);
      o.value = codigo;
      o.lang = codigo;
    }
  }

  function marcarElegido(lista, id) {
    for (const b of lista.querySelectorAll('button[data-id]')) {
      b.setAttribute('aria-pressed', String(b.dataset.id === id));
    }
  }

  raiz.AstrosVisor.ficha = {
    mostrarFicha: mostrarFicha, construirLista: construirLista, nombrarLista: nombrarLista, llenarIdiomas: llenarIdiomas, marcarElegido: marcarElegido
  };
})(globalThis);
