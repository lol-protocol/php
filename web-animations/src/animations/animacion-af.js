const container = requireElement('#mandalaContainer');

for (let i = 0; i < 6; i++) {
    const ring = createDiv('mandala-ring');
    ring.style.inset = (i * 8) + '%';
    container.appendChild(ring);
}

const dotPoints = Patterns.createRadial(12, 38); // % del mandala: entre el segundo anillo y el tercero
dotPoints.forEach(p => {
    const dot = createDiv('mandala-dot');
    dot.style.left = 50 + p.x + '%';
    dot.style.top = 50 + p.y + '%';
    container.appendChild(dot);
});

const toggle = new AnimationToggle('.mandala-container');
