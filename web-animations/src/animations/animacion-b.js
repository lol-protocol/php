const container = requireElement('#bouncingContainer');
const ball1 = requireElement('#ball1');
const ball2 = requireElement('#ball2');

class Ball extends PhysicsObject {
    constructor(element, bounds, radius) {
        super(element, {
            x: Math.random() * (bounds.width - radius * 2) + radius,
            y: Math.random() * (bounds.height - radius * 2) + radius,
            vx: (Math.random() - 0.5) * 4,
            vy: (Math.random() - 0.5) * 4,
            radius: radius,
            bounceCoeff: 1,
            bounceMode: 'reflect',
            bounds: bounds
        });
        this.render();
    }
}

// client* y no offset*: sin el borde, que las bolas pisaban.
const bounds = { width: container.clientWidth, height: container.clientHeight };
const balls = [
    new Ball(ball1, bounds, 20),
    new Ball(ball2, bounds, 25)
];

const manager = new AnimationManager(balls);
const toggle = new ManagerToggle(manager);
manager.start();

window.addEventListener('resize', () => {
    bounds.width = container.clientWidth;
    bounds.height = container.clientHeight;
    balls.forEach(ball => ball.keepInside());
});
