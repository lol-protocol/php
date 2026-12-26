// Copia al portapapeles con navigator.clipboard y, si la página no es segura o lo rechaza, con un campo
// oculto y execCommand. Devuelve si se pudo copiar.
async function copyToClipboard(text) {
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch (err) {
    const focused = document.activeElement; // field.select() se lleva el foco
    const field = document.createElement('textarea');
    field.value = text;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    let copied = false;
    try { copied = document.execCommand('copy'); } catch (failure) { /* no se copió */ }
    field.remove();
    focused?.focus();
    return copied;
  }
}

const FEEDBACK_MS = 2000;

// Muestra un rato el mensaje en el botón y le devuelve su texto, aunque se pulse varias veces seguidas.
function showButtonFeedback(button, message) {
  if (button.dataset.originalText === undefined) button.dataset.originalText = button.textContent;
  button.textContent = message;
  clearTimeout(button.feedbackTimer);
  button.feedbackTimer = setTimeout(() => {
    button.textContent = button.dataset.originalText;
    delete button.dataset.originalText;
  }, FEEDBACK_MS);
}
