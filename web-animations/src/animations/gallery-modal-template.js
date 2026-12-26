// El HTML del modal de detalles de una animación.
const ModalTemplate = {
  DIFFICULTY_COLORS: {
    'Fácil': '#2e7d32',
    'Medio': '#b45309',
    'Alto': '#c62828',
  },

  section(title, content) {
    return `<div class="modal-section"><h3>${title}</h3>${content}</div>`;
  },

  build(data, animId, iframeHtml) {
    const page = `animacion-${animId}`;
    const iframeCode = iframeHtml.replaceAll('<', '&lt;');
    const links = [['html', 'Ver Animación'], ['css', 'Ver CSS'], ['js', 'Ver JS']]
      .map(([ext, label]) => `<a href="${page}.${ext}" target="_blank" class="link-btn">${label} ↗</a>`).join('');
    const techniques = techniqueTags(data.techniques, 'technique-tag');

    return `
      <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-header">
          <h2 id="modal-title">${data.title}</h2>
          <button type="button" class="modal-close" aria-label="Cerrar">&times;</button>
        </div>
        <div class="modal-body">
          ${this.section('📝 Descripción', `<p>${data.description}</p>`)}
          <div class="modal-grid">
            ${this.section('📊 Dificultad', `<div class="difficulty-badge" style="background:${this.DIFFICULTY_COLORS[data.difficulty]}">${data.difficulty}</div>`)}
            ${this.section('🏷️ Categoría', `<div class="category-badge">${data.category}</div>`)}
          </div>
          ${this.section('⚙️ Técnicas Utilizadas', `<div class="techniques-list">${techniques}</div>`)}
          ${this.section('📋 Archivo HTML', `<code class="code-block">src/animations/${page}.html</code>`)}
          ${this.section('💻 Código de Inicio Rápido', `<textarea class="code-block code-textarea" aria-label="Código para insertar la animación" readonly>${iframeCode}</textarea><button type="button" class="copy-btn copy-iframe-btn">Copiar iframe</button>`)}
          ${this.section('🔗 Links', `<div class="links-grid">${links}</div>`)}
        </div>
      </div>
    `;
  },
};
