// Modal de detalles de la galería (index.html): abrirlo, cerrarlo, el foco y los clics. Su HTML está en
// gallery-modal-template.js y la copia al portapapeles, en gallery-clipboard.js.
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
      if (btn) GalleryClipboard.copy(btn.parentElement.querySelector('textarea').value, btn);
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

  async copyAnimationCode(animId) {
    const btn = document.querySelector(`[data-anim-id="${animId}"] ${GalleryModal.SELECTORS.COPY_BTN}`);
    await GalleryClipboard.copy(GalleryClipboard.iframeCode(animId), btn);
  }

  showDetailsModal(animId) {
    const data = getAnimationById(animId);
    if (!data) return;

    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = ModalTemplate.build(data, animId);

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
