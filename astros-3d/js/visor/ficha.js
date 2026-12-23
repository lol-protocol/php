/*
 * La ficha de un astro (nombre, categoría y sus datos) y la lista de astros para elegir. Es la parte del visor
 * que arma elementos del DOM; el texto sale de js/visor/formato-ficha.js. Solo navegador (AstrosVisor.ficha).
 */
(function (raiz) {
  'use strict';

  const F = raiz.AstrosVisor.formatoFicha;

  function mostrarFicha(ficha, canvas, a, astros) {
    const dl = document.createElement('dl');
    for (const [etiqueta, valor] of F.filasFicha(a, astros)) {
      const dt = document.createElement('dt');
      dt.textContent = etiqueta;
      const dd = document.createElement('dd');
      dd.textContent = valor;
      dl.appendChild(dt);
      dl.appendChild(dd);
    }
    ficha.replaceChildren();
    // El nombre accesible del lienzo dice qué astro se ve, igual que la ficha.
    canvas.setAttribute('aria-label', 'Vista 3D de ' + a.nombre);
    const h = document.createElement('h2');
    h.textContent = a.nombre;
    const p = document.createElement('p');
    p.className = 'categoria';
    p.textContent = F.ETIQUETA_CATEGORIA[a.categoria];
    ficha.appendChild(h);
    ficha.appendChild(p);
    ficha.appendChild(dl);
    const enlace = raiz.AstrosVisor.enlaces.enlaceAEfemerides(a);
    if (enlace) {
      const parrafo = document.createElement('p');
      const vinculo = document.createElement('a');
      vinculo.href = enlace.href;
      vinculo.textContent = enlace.texto;
      parrafo.appendChild(vinculo);
      ficha.appendChild(parrafo);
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
      const h = document.createElement('h2');
      h.textContent = g.titulo;
      sec.appendChild(h);
      for (const a of g.astros) {
        const b = document.createElement('button');
        b.type = 'button';
        b.dataset.id = a.id;
        if (a.categoria === 'sol') {
          const punto = document.createElement('span');
          punto.className = 'punto';
          punto.setAttribute('aria-hidden', 'true');
          punto.style.background = a.textura.color || '#ffffff';
          b.appendChild(punto);
        }
        b.appendChild(document.createTextNode(a.nombre));
        b.setAttribute('aria-pressed', 'false');
        b.addEventListener('click', () => alElegir(a.id));
        sec.appendChild(b);
      }
      lista.appendChild(sec);
    }
  }

  function marcarElegido(lista, id) {
    for (const b of lista.querySelectorAll('button[data-id]')) {
      b.setAttribute('aria-pressed', String(b.dataset.id === id));
    }
  }

  raiz.AstrosVisor.ficha = { mostrarFicha: mostrarFicha, construirLista: construirLista, marcarElegido: marcarElegido };
})(globalThis);
