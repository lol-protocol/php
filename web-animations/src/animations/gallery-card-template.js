// La tarjeta de una animación en la galería (la usa gallery-controller.js).
// La lista de técnicas como etiquetas, en la tarjeta y en el modal.
function techniqueTags(techniques, className) {
    return techniques.map(t => `<span class="${className}">${t}</span>`).join('');
}

function createCard(anim) {
    const card = document.createElement('div');
    card.className = 'card';
    card.dataset.animId = anim.id;
    const techniques = techniqueTags(anim.techniques, 'technique-chip');

    card.innerHTML = `
        <div class="card-header"><div class="card-letter" aria-hidden="true">${anim.id.toUpperCase()}</div></div>
        <div class="card-meta">
            <span class="category-tag">${anim.category}</span>
            <span class="difficulty-tag">${anim.difficulty}</span>
        </div>
        <div class="card-title">${anim.title}</div>
        <div class="card-desc">${anim.description}</div>
        <div class="techniques">${techniques}</div>
        <div class="card-actions">
            <a href="animacion-${anim.id}.html" class="action-btn card-link">Abrir →</a>
            <button class="action-btn copy-code-btn" title="Copiar código HTML" aria-label="Copiar código de ${anim.title}">📋</button>
            <button class="action-btn view-details-btn" title="Ver detalles" aria-label="Ver detalles de ${anim.title}">ℹ️</button>
        </div>
    `;
    // La tarjeta entera se ve clicable (mano y realce): un clic fuera de sus controles abre la animación.
    card.addEventListener('click', (e) => {
        if (!e.target.closest('a, button') && !String(window.getSelection())) card.querySelector('.card-link').click();
    });
    return card;
}
