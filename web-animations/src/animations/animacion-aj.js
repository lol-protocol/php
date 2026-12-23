const container = document.getElementById('sandContainer');

if (!container) {
    console.error('Sand container not found');
    throw new Error('Animation setup failed: #sandContainer not found');
}

function createGrain() {
    const grain = createDiv('sand-grain');
    grain.style.left = (145 + Math.random() * 10 - 5) + 'px';
    grain.style.animationDuration = (Math.random() * 2 + 2) + 's';
    grain.addEventListener('animationend', () => grain.remove());
    container.appendChild(grain);
}

const toggle = new ParticleEmitterToggle(createGrain, 150);
toggle.startEmitting();
