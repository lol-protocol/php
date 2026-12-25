const container = requireElement('#particleContainer');
const particleColors = Object.values(Colors).map(color => color.main);

// Only what is its own: how a particle is born. Gravity, bouncing and drawing come from PhysicsObject,
// whose x, y are the centre of the circle. It bounces against the window (PhysicsObject's default bounds),
// which follows a resize.
class Particle extends PhysicsObject {
    constructor() {
        const size = Math.random() * 20 + 5;
        const el = createDiv('particle');
        el.style.background = particleColors[Math.floor(Math.random() * particleColors.length)];
        el.style.width = size + 'px';
        el.style.height = size + 'px';
        container.appendChild(el);

        super(el, {
            x: Math.random() * window.innerWidth,
            y: Math.random() * window.innerHeight * 0.3,
            vx: (Math.random() - 0.5) * 4,
            vy: Math.random() * 2 + 1,
            radius: size / 2,
            bounceCoeff: 0.8
        });
    }
}

const particles = [];
for (let i = 0; i < 15; i++) {
    particles.push(new Particle());
}

const manager = new AnimationManager(particles);
const toggle = new ManagerToggle(manager);
manager.start();

// Después del escucha de PhysicsObject, que ya actualizó los bordes de la ventana.
window.addEventListener('resize', () => particles.forEach(particle => particle.keepInside()));
