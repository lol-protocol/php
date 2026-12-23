const RUNG_COUNT = 14;

// Cada peldaño gira un poco más adelantado que el anterior: así sus dos extremos dibujan la doble hélice.
createAnimatedElements(RUNG_COUNT, 'dna-rung', '#dnaContainer').forEach((rung, i) => {
    rung.style.top = (i / RUNG_COUNT * 100) + '%';
    rung.style.animationDelay = '-' + generateCascadeDelay(i, 0.35);
});

const toggle = new AnimationToggle('.dna-rung');
