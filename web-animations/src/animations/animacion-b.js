const container = requireElement('#bouncingContainer');
const ball1 = requireElement('#ball1');
const ball2 = requireElement('#ball2');

// client* y no offset*: sin el borde, que las bolas pisaban.
const measure = () => ({ width: container.clientWidth, height: container.clientHeight });
const bounds = measure();
const balls = [
    new BouncingBall(ball1, bounds, 20),
    new BouncingBall(ball2, bounds, 25)
];

const manager = new AnimationManager(balls);
const toggle = new ManagerToggle(manager);
manager.start();

window.addEventListener('resize', () => {
    Object.assign(bounds, measure()); // el mismo objeto: las bolas lo tienen guardado
    balls.forEach(ball => ball.keepInside());
});
