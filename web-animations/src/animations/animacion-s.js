const container = requireElement('#dominoContainer');

const DOMINO_COUNT = 10;

function buildDominoes() {
    container.innerHTML = '';
    for (let i = 0; i < DOMINO_COUNT; i++) {
        const domino = createDiv('domino fall');
        domino.style.animationDelay = generateCascadeDelay(i, 0.15);
        container.appendChild(domino);
    }
}

const toggle = new SequenceToggle(buildDominoes, 3000);
toggle.scheduleNext();
