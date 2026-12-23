const container = document.getElementById('starRainContainer');

if (!container) {
    console.error('Star rain container not found');
    throw new Error('Animation setup failed: #starRainContainer not found');
}

function createFallingStar() {
    const star = createDiv('falling-star');
    star.textContent = '★';
    star.style.left = Math.random() * 400 + 'px';
    star.style.animationDuration = (Math.random() * 3 + 2) + 's';
    star.addEventListener('animationend', () => star.remove());
    container.appendChild(star);
}

const toggle = new ParticleEmitterToggle(createFallingStar, 200);
toggle.startEmitting();
