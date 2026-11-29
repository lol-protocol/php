const container = document.getElementById('dominoContainer');

if (!container) {
    console.error('Domino container not found');
    throw new Error('Animation setup failed: #dominoContainer not found');
}

const COUNT = 10;

function buildDominoes() {
    container.innerHTML = '';
    for (let i = 0; i < COUNT; i++) {
        const domino = createDiv('domino fall');
        domino.style.animationDelay = generateCascadeDelay(i, COUNT, 0.15);
        container.appendChild(domino);
    }
}

const toggle = new SequenceToggle(buildDominoes, 3000);
toggle.scheduleNext();
