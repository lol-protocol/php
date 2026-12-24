const pyramid = requireElement('#pyramid');

function buildPyramid() {
    pyramid.innerHTML = '';
    let blockIndex = 0;
    for (let i = 5; i > 0; i--) {
        const row = createDiv('pyramid-row');
        for (let j = 0; j < i; j++) {
            const block = createDiv('block appear');
            block.style.animationDelay = generateCascadeDelay(blockIndex);
            row.appendChild(block);
            blockIndex++;
        }
        pyramid.appendChild(row);
    }
}

const toggle = new SequenceToggle(buildPyramid, 4000);
toggle.scheduleNext();
