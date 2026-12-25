// El código para insertar una animación y su copia al portapapeles, con el aviso en el botón.
const GalleryClipboard = {
  FEEDBACK_MS: 2000,

  // Un iframe y no el HTML suelto: cada animación necesita su propio marcado, que solo está en su página.
  iframeCode(animId) {
    return `<iframe src="src/animations/animacion-${animId}.html" width="100%" height="600"></iframe>`;
  },

  // Con navigator.clipboard y, si la página no es segura o lo rechaza, con un campo oculto y execCommand.
  // Devuelve si se pudo copiar.
  async write(text) {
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
  },

  async copy(text, btn) {
    this.showFeedback(btn, await this.write(text) ? '✅ Copiado!' : '❌ Error');
  },

  showFeedback(btn, message) {
    if (btn.dataset.originalText === undefined) btn.dataset.originalText = btn.textContent;
    btn.textContent = message;
    clearTimeout(btn.feedbackTimer);
    btn.feedbackTimer = setTimeout(() => {
      btn.textContent = btn.dataset.originalText;
      delete btn.dataset.originalText;
    }, this.FEEDBACK_MS);
  },
};
