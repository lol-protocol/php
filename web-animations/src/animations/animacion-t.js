Gears.createTrain(requireElement('.gears-svg'), {
    start: { x: 105, y: 150 },
    toothSize: 10,
    secondsPerTooth: 0.25,
    gears: [{ teeth: 12 }, { teeth: 8 }],
});

const toggle = new AnimationToggle('.gear');
