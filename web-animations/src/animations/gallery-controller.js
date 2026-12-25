// Busca/filtra las 36 animaciones y arma las tarjetas de la galería (index.html); separado de
// gallery-modal.js, que maneja el modal de detalles y «Copiar iframe».

class GalleryController {
    constructor() {
        this.groups = ['initial', 'extended', 'complex'];
        this.gridEls = Object.fromEntries(this.groups.map(g => [g, document.getElementById(`${g}-grid`)]));
        this.sectionEls = Object.fromEntries(this.groups.map(g => [g, document.getElementById(`${g}-section`)]));
        this.resultCountEl = document.getElementById('resultCount');
        this.currentFilter = 'all';
        this.currentCategoryFilter = null;
        this.searchTerm = '';
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.render();
    }

    setupEventListeners() {
        document.getElementById('searchInput').addEventListener('input', (e) => {
            this.searchTerm = e.target.value;
            this.render();
        });

        this.attachFilterListeners('[data-filter]', (e) => {
            this.currentFilter = e.target.dataset.filter;
            this.currentCategoryFilter = null;
            this.updateActiveButton(e.target);
        });

        this.attachFilterListeners('[data-filter-category]', (e) => {
            this.currentCategoryFilter = e.target.dataset.filterCategory;
            this.currentFilter = null;
            this.updateActiveButton(e.target);
        });
    }

    attachFilterListeners(selector, callback) {
        document.querySelectorAll(selector).forEach(btn => {
            btn.addEventListener('click', (e) => {
                callback(e);
                this.render();
            });
        });
    }

    updateActiveButton(target) {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.toggle('active', b === target));
    }

    // Sin mayúsculas ni tildes: «brujula» encuentra «Brújula».
    normalize(text) {
        return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
    }

    matchesFilters(anim) {
        const matchesSearch = this.normalize(`${anim.title}\n${anim.description}`).includes(this.normalize(this.searchTerm));
        const matchesCategory = !this.currentCategoryFilter || anim.category === this.currentCategoryFilter;
        return matchesSearch && matchesCategory;
    }

    createCard(anim) {
        const card = document.createElement('div');
        card.className = 'card';
        card.dataset.animId = anim.id;
        const techniques = anim.techniques.map(t => `<span class="technique-chip">${t}</span>`).join('');

        card.innerHTML = `
            <div class="card-header"><div class="card-letter">${anim.id.toUpperCase()}</div></div>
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
        return card;
    }

    renderGroup(groupId) {
        const grid = this.gridEls[groupId];
        grid.innerHTML = '';

        if (this.currentFilter && this.currentFilter !== 'all' && this.currentFilter !== groupId) {
            this.sectionEls[groupId].style.display = 'none';
            return 0;
        }

        const cards = animationsData[groupId].animations
            .filter(anim => this.matchesFilters(anim))
            .map(anim => this.createCard(anim));

        cards.forEach(card => grid.appendChild(card));
        this.sectionEls[groupId].style.display = cards.length > 0 ? 'block' : 'none';
        return cards.length;
    }

    render() {
        const total = this.groups.reduce((sum, group) => sum + this.renderGroup(group), 0);
        document.getElementById('noResults').hidden = total > 0;
        this.resultCountEl.textContent = `Mostrando ${total} de ${getAllAnimations().length} animaciones`;
    }
}

// Inicializar cuando el DOM esté listo
new GalleryController();
