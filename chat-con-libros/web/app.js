'use strict';

// Todo el texto que viene del servidor se inserta con textContent: nada se interpreta como HTML.
// Los mismos topes que valida el servidor (Dialogo::MAX_HISTORIAL y HistorialDelCliente::MAX_TURNO).
const MAX_TURNOS = 3;
const MAX_TURNO = 2000;
const API = 'api.php';

// Los textos de la página vienen del servidor, en el idioma del libro elegido (datos/estaticos/idiomas/<código>.tsv).
let textos = {};
let idiomaActual = 'es';

// Un texto de la página en el idioma actual o, en la lista de libros, en el de cada libro.
function t(clave, datos, idioma) {
  const texto = (textos[idioma || idiomaActual] || textos.es || {})[clave] || (textos.es || {})[clave] || '';
  // De una sola vez: un título que diga «{autor}» se queda como está.
  return texto.replace(/\{(\w+)\}/g, (marca, nombre) => String((datos || {})[nombre] ?? marca));
}

// Pone en cada elemento con «data-t…» su texto en el idioma actual; si falta, deja el que trae la página.
function ponerTextos(dato, poner) {
  const atributo = 'data-' + dato.replace(/[A-Z]/g, (c) => '-' + c.toLowerCase());
  for (const e of document.querySelectorAll('[' + atributo + ']')) {
    const texto = t(e.dataset[dato]);
    if (texto) poner(e, texto);
  }
}

function aplicarIdioma() {
  const opcion = selLibro.selectedOptions[0];
  idiomaActual = (opcion && opcion.dataset.idioma) || 'es';
  document.documentElement.lang = idiomaActual;
  ponerTextos('t', (e, texto) => { e.textContent = texto; });
  ponerTextos('tPlaceholder', (e, texto) => { e.placeholder = texto; });
  ponerTextos('tAria', (e, texto) => { e.setAttribute('aria-label', texto); });
  // La casilla del estilo solo tiene sentido en un libro con tabla de modernización.
  const conEstilos = !!opcion && opcion.dataset.estilos === '1';
  campoEstilo.hidden = !conEstilos;
  if (!conEstilos) casillaOriginal.checked = false;
  notaIaTexto();
}

const selLibro = document.getElementById('libro');
const casillaIa = document.getElementById('usar-ia');
const casillaOriginal = document.getElementById('estilo-original');
const campoEstilo = document.getElementById('campo-estilo');
const notaIa = document.getElementById('nota-ia');
const conversacion = document.getElementById('conversacion');
const errorCaja = document.getElementById('error');
const formulario = document.getElementById('formulario');
const entrada = document.getElementById('pregunta');
const boton = document.getElementById('enviar');

let historial = [];
let ia = { disponible: false, motivo: '' };

function notaIaTexto() {
  notaIa.textContent = ia.disponible ? t('ia-nota') : t('ia-no') + ' ' + (ia.motivo || '');
}

function mostrarError(texto) {
  errorCaja.textContent = texto;
  errorCaja.hidden = !texto;
}

// Lo que se dice de un error: el motivo del servidor y, si ni se pudo conectar (fetch da un TypeError en inglés), el mensaje de siempre.
function motivoDe(e, porDefecto) {
  return (e instanceof TypeError ? '' : e.message) || t('error') || porDefecto;
}

function elemento(etiqueta, clase, texto) {
  const e = document.createElement(etiqueta);
  if (clase) e.className = clase;
  if (texto !== undefined) e.textContent = texto;
  return e;
}

function mostrarMensaje(caja) {
  conversacion.appendChild(caja);
  caja.scrollIntoView({ block: 'end' });
}

function agregarUsuario(texto) {
  const caja = elemento('div', 'msg usuario');
  caja.appendChild(elemento('p', 'texto', texto));
  mostrarMensaje(caja);
}

const ETIQUETAS = { reglas: 'etiqueta.reglas', busqueda: 'etiqueta.busqueda', ia: 'etiqueta.ia' };

function agregarLibro(r) {
  const caja = elemento('div', 'msg libro' + (r.aviso ? ' aviso-caja' : ''));
  if (r.aviso) caja.appendChild(elemento('p', 'aviso', r.aviso));
  caja.appendChild(elemento('p', 'texto', r.texto));
  if (Array.isArray(r.citas) && r.citas.length > 0) {
    const detalles = elemento('details');
    detalles.appendChild(elemento('summary', '', t('pasajes', { n: r.citas.length })));
    for (const c of r.citas) {
      const cita = elemento('blockquote');
      cita.appendChild(elemento('span', 'cap', c.capitulo));
      cita.appendChild(document.createTextNode(c.texto));
      detalles.appendChild(cita);
    }
    caja.appendChild(detalles);
  }
  caja.appendChild(elemento('span', 'etiqueta', t(ETIQUETAS[r.modo] || '')));
  mostrarMensaje(caja);
}

function reiniciar() {
  historial = [];
  conversacion.replaceChildren();
  mostrarError('');
  aplicarIdioma();
  const opcion = selLibro.selectedOptions[0];
  agregarLibro({ modo: 'reglas', texto: t('saludo', { titulo: opcion ? opcion.dataset.titulo : '' }), citas: [] });
}

// El cuerpo de la respuesta como JSON; si el servidor no devolvió JSON (una página de error, un fallo de PHP), un objeto vacío,
// para que se muestre el mensaje de siempre y no «Unexpected token <».
async function leerJson(r) {
  try {
    return await r.json();
  } catch (e) {
    return {};
  }
}

// Una respuesta como turno del historial, recortada al tope del servidor: si se manda más larga, rechaza la pregunta que sigue.
// Array.from corta por caracteres y no parte un emoji por la mitad.
function recortarTurno(texto) {
  return Array.from(texto).slice(0, MAX_TURNO).join('');
}

// «/original» y «/moderno» valen para lo que sigue, pero el servidor no guarda nada entre pedidos: lo recuerda la casilla.
function seguirOrdenDeEstilo(pregunta) {
  const orden = pregunta.match(/^\/(original|moderno)$/i);
  if (orden && !campoEstilo.hidden) casillaOriginal.checked = orden[1].toLowerCase() === 'original';
}

async function cargar() {
  try {
    const r = await fetch(API + '?accion=libros');
    const datos = await leerJson(r);
    if (!r.ok || !Array.isArray(datos.libros) || !datos.ia) throw new Error(datos.error);
    textos = datos.textos || {};
    for (const l of datos.libros) {
      const o = document.createElement('option');
      o.value = l.id;
      if (l.error) {
        // Un EPUB que no se pudo leer: aparece, pero no se puede elegir, y dice por qué.
        o.disabled = true;
        o.textContent = l.titulo + ' (' + t('ilegible', { motivo: l.error }, l.idioma) + ')';
      } else {
        const coleccion = l.libros > 0 ? ' · ' + t('coleccion', { n: l.libros }, l.idioma) : '';
        // Los libros de la colección que no se pudieron leer: se consulta sin ellos, pero se dice.
        const aviso = l.aviso ? ' (' + t('ilegible', { motivo: l.aviso }, l.idioma) + ')' : '';
        o.textContent = l.titulo + ' — ' + l.autor + coleccion + aviso;
      }
      o.dataset.titulo = l.titulo;
      o.dataset.idioma = l.idioma || 'es';
      o.dataset.estilos = l.estilos ? '1' : '';
      selLibro.appendChild(o);
    }
    ia = datos.ia;
    casillaIa.disabled = !ia.disponible;
    // Sin libros, o si ninguno se puede leer, no hay a quién preguntarle.
    if (datos.libros.every((l) => l.error)) {
      aplicarIdioma();
      mostrarError(t('sin-libros'));
      boton.disabled = true;
      return;
    }
    reiniciar();
  } catch (e) {
    mostrarError(motivoDe(e, 'No pude cargar los libros.'));
    boton.disabled = true;
  }
}

formulario.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const pregunta = entrada.value.trim();
  if (!pregunta) return;
  mostrarError('');
  agregarUsuario(pregunta);
  entrada.value = '';
  boton.disabled = true;
  // Si se cambiara de libro ahora, la respuesta caería en la conversación del otro.
  selLibro.disabled = true;
  boton.textContent = t('buscando');
  try {
    const r = await fetch(API + '?accion=preguntar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        libro: selLibro.value,
        pregunta,
        modo: casillaIa.checked ? 'ia' : 'sin-ia',
        estilo: casillaOriginal.checked && !campoEstilo.hidden ? 'original' : 'moderno',
        historial,
      }),
    });
    const datos = await leerJson(r);
    if (!r.ok || typeof datos.texto !== 'string') throw new Error(datos.error);
    agregarLibro(datos);
    seguirOrdenDeEstilo(pregunta);
    if (datos.modo !== 'reglas') {
      historial.push({ pregunta, respuesta: recortarTurno(datos.texto) });
      historial = historial.slice(-MAX_TURNOS);
    }
  } catch (e) {
    mostrarError(motivoDe(e, 'Algo salió mal.'));
  } finally {
    boton.disabled = false;
    selLibro.disabled = false;
    boton.textContent = t('preguntar');
    entrada.focus();
  }
});

selLibro.addEventListener('change', reiniciar);
cargar();
