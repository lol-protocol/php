const container = requireElement('#bouncingContainer');
const ball1 = requireElement('#ball1');
const ball2 = requireElement('#ball2');

// client* y no offset*: sin el borde, que las bolas pisaban.
const bounds = { width: container.clientWidth, height: container.clientHeight };
const balls = [
    new BouncingBall(ball1, bounds, 20),
    new BouncingBall(ball2, bounds, 25)
];

const manager = new AnimationManager(balls);
const toggle = new ManagerToggle(manager);
manager.start();

window.addEventListener('resize', () => {
    bounds.width = container.clientWidth;
    bounds.height = container.clientHeight;
    balls.forEach(ball => ball.keepInside());
});
