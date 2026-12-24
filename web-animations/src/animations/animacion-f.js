const shapes = [
    "M100,100 m-80,0 a80,80 0 1,0 160,0 a80,80 0 1,0 -160,0",
    "M30,30 L170,30 L170,170 L30,170 Z",
    "M100,20 L170,170 L30,170 Z",
    "M100,20 L169.28,60 L169.28,140 L100,180 L30.72,140 L30.72,60 Z"
];

const path = requireElement('.morph-shape path');

let currentShape = 0;

function morphShape() {
    currentShape = (currentShape + 1) % shapes.length;
    path.setAttribute('d', shapes[currentShape]);
}

const toggle = new SequenceToggle(morphShape, 2000);
toggle.scheduleNext();
