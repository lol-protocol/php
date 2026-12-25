const container = requireElement('#starRainContainer');

function createFallingStar() {
    const star = createDiv('falling-star');
    star.textContent = '★';
    star.style.left = Math.random() * 95 + '%';
    star.style.animationDuration = Effects.randomBetween(2, 5) + 's';
    appendTransient(container, star);
}

const toggle = new ParticleEmitterToggle(createFallingStar, 200);
toggle.startEmitting();
