const container = requireElement('#mandalaContainer');

for (let i = 0; i < 6; i++) {
    const ring = createDiv('mandala-ring');
    ring.style.inset = (i * 8) + '%';
    container.appendChild(ring);
}

const dotPoints = Patterns.createRadial(12, 140);
dotPoints.forEach(p => {
    const dot = createDiv('mandala-dot');
    dot.style.transform = `translate(calc(-50% + ${p.x}px), calc(-50% + ${p.y}px))`;
    container.appendChild(dot);
});

const toggle = new AnimationToggle('.mandala-container');
