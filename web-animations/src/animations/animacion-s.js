const container = requireElement('#dominoContainer');

const DOMINO_COUNT = 10;

function buildDominoes() {
    container.innerHTML = '';
    createAnimatedElements(DOMINO_COUNT, 'domino fall', container, null).forEach((domino, i) => {
        domino.style.animationDelay = generateCascadeDelay(i, 0.15);
    });
}

const toggle = new SequenceToggle(buildDominoes, 3000);
toggle.scheduleNext();
