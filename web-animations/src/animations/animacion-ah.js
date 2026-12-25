const container = requireElement('#starRainContainer');

function createFallingStar() {
    const star = createDiv('falling-star');
    star.textContent = '★';
    star.style.left = Math.random() * 95 + '%';
    star.style.animationDuration = (Math.random() * 3 + 2) + 's';
    appendUntilAnimationEnds(container, star);
}

const toggle = new ParticleEmitterToggle(createFallingStar, 200);
toggle.startEmitting();
