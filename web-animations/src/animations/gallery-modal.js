// Modal de detalles de la galería (index.html) y copia al portapapeles del código para insertar una animación.
class GalleryModal {
  static SELECTORS = {
    CARD: '[data-anim-id]',
    COPY_BTN: '.copy-code-btn',
    DETAILS_BTN: '.view-details-btn',
    MODAL_CLOSE: '.modal-close',
    // El que se está cerrando sigue 300 ms en la página: contarlo dejaba sin cerrar uno abierto enseguida.
    MODAL_OVERLAY: '.modal-overlay:not(.closing)',
    COPY_IFRAME_BTN: '.copy-iframe-btn',
  };

  static FEEDBACK_MS = 2000;

  constructor() {
    this.opener = null; // el botón que abrió el modal: el foco vuelve a él al cerrarlo
    this.initializeEventListeners();
  }

  initializeEventListeners() {
    document.addEventListener('click', (e) => {
      // El modal cuelga de <body>, fuera de las tarjetas: se cierra con la × o con un clic en el fondo
      // antes de buscar la tarjeta (con ella por delante, ni la × ni el fondo cerraban nada).
      if (e.target.closest(GalleryModal.SELECTORS.MODAL_CLOSE) ||
          e.target.matches(GalleryModal.SELECTORS.MODAL_OVERLAY)) {
        this.closeModal();
        return;
      }

      const card = e.target.closest(GalleryModal.SELECTORS.CARD);
      if (!card) return;

      const animId = card.dataset.animId;
      if (e.target.closest(GalleryModal.SELECTORS.COPY_BTN)) {
        this.copyAnimationCode(animId);
      } else if (e.target.closest(GalleryModal.SELECTORS.DETAILS_BTN)) {
        this.showDetailsModal(animId);
      }
    });

    // El botón «Copiar iframe» está dentro del modal, fuera de las tarjetas.
    document.addEventListener('click', (e) => {
      const btn = e.target.closest(GalleryModal.SELECTORS.COPY_IFRAME_BTN);
      if (btn) this.copyText(btn.parentElement.querySelector('textarea').value, btn);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') this.closeModal();
      else if (e.key === 'Tab') this.keepFocusInModal(e);
    });
  }

  // Con el modal abierto, Tab y Mayús+Tab dan la vuelta dentro de él en vez de salir a la página de atrás.
  keepFocusInModal(e) {
    const modal = document.querySelector(GalleryModal.SELECTORS.MODAL_OVERLAY);
    if (!modal) return;
    const focusables = [...modal.querySelectorAll('button, a[href], textarea, [tabindex]:not([tabindex="-1"])')];
    if (focusables.length === 0) return;
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    if (!modal.contains(document.activeElement)) {
      e.preventDefault();
      first.focus();
    } else if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }

  // Método propio para que las pruebas puedan reemplazarlo.
  writeClipboard(text) {
    return copyToClipboard(text);
  }

  async copyText(text, btn) {
    this.showButtonFeedback(btn, await this.writeClipboard(text) ? '✅ Copiado!' : '❌ Error');
  }

  // Un iframe y no el HTML suelto: cada animación necesita su propio marcado, que solo está en su página.
  getIframeCode(animId) {
    return `<iframe src="src/animations/animacion-${animId}.html" width="100%" height="600"></iframe>`;
  }

  async copyAnimationCode(animId) {
    const btn = document.querySelector(`[data-anim-id="${animId}"] ${GalleryModal.SELECTORS.COPY_BTN}`);
    await this.copyText(this.getIframeCode(animId), btn);
  }

  showButtonFeedback(btn, message) {
    if (btn.dataset.originalText === undefined) btn.dataset.originalText = btn.textContent;
    btn.textContent = message;
    clearTimeout(btn.feedbackTimer);
    btn.feedbackTimer = setTimeout(() => {
      btn.textContent = btn.dataset.originalText;
      delete btn.dataset.originalText;
    }, GalleryModal.FEEDBACK_MS);
  }

  showDetailsModal(animId) {
    const data = getAnimationById(animId);
    if (!data) return;

    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = ModalTemplate.build(data, animId, this.getIframeCode(animId));

    this.opener = document.activeElement;
    document.body.appendChild(modal);
    setTimeout(() => modal.classList.add('active'), 10);
    modal.querySelector(GalleryModal.SELECTORS.MODAL_CLOSE).focus();
  }

  closeModal() {
    const modal = document.querySelector(GalleryModal.SELECTORS.MODAL_OVERLAY);
    if (modal) {
      modal.classList.remove('active');
      modal.classList.add('closing');
      setTimeout(() => modal.remove(), 300);
      // El foco vuelve al botón que abrió el modal (si sigue en la página).
      if (this.opener?.isConnected) this.opener.focus();
      this.opener = null;
    }
  }
}

// Estilos del modal (.modal-*, .code-block, .link-btn, etc.) viven en
// gallery-modal.css.
window.galleryModal = new GalleryModal();
