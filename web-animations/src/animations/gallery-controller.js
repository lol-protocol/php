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
        this.showCounts();
        this.updateActiveButton(document.querySelector('.filter-btn.active'));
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

    // Las cifras de los botones salen del catálogo, no escritas a mano en el HTML.
    showCounts() {
        document.querySelectorAll('[data-filter]').forEach(button => {
            const { filter } = button.dataset;
            const count = filter === 'all' ? getAllAnimations().length : animationsData[filter].animations.length;
            button.textContent = `${button.dataset.label} (${count})`;
        });
    }

    updateActiveButton(target) {
        document.querySelectorAll('.filter-btn').forEach(button => {
            button.classList.toggle('active', button === target);
            button.setAttribute('aria-pressed', String(button === target));
        });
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

    renderGroup(groupId) {
        const grid = this.gridEls[groupId];
        grid.innerHTML = '';

        if (this.currentFilter && this.currentFilter !== 'all' && this.currentFilter !== groupId) {
            this.sectionEls[groupId].style.display = 'none';
            return 0;
        }

        const cards = animationsData[groupId].animations
            .filter(anim => this.matchesFilters(anim))
            .map(createCard);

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
