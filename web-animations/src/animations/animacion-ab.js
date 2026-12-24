Gears.createTrain(requireElement('.gears-svg'), {
    start: { x: 125, y: 180 },
    toothSize: 10,
    secondsPerTooth: 0.3,
    gears: [{ teeth: 16 }, { teeth: 10, angle: -45 }, { teeth: 12, angle: 35 }],
});

const toggle = new AnimationToggle('.gear');
