// Copia al portapapeles con navigator.clipboard y, si la página no es segura o lo rechaza, con un campo
// oculto y execCommand. Devuelve si se pudo copiar.
async function copyToClipboard(text) {
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch (err) {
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
    return copied;
  }
}
