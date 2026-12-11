// ScreenDeviceManager: monitors, phones, tablets and e-readers.

// monitors, smartphones, tablets, e-readers: the order of loadAllDevices()
const DEVICE_FILES = [
    '../devices/monitors.csv', '../devices/smartphones.csv', '../devices/tablets.csv', '../devices/ereaders.csv'
];

class ScreenDeviceManager {
    static TYPE_CONFIG = [
        {list: 'monitors', idField: 'monitor_type', type: 'monitor'},
        {list: 'smartphones', idField: 'device_name', type: 'phone'},
        {list: 'tablets', idField: 'device_name', type: 'tablet'},
        {list: 'ereaders', idField: 'device_name', type: 'ereader'}
    ];

    /** @param {Array} [devices] @deprecated since 2026-11: ignored, the lists come from loadAllDevices(). */
    constructor(devices = []) {
        this.monitors = [];
        this.smartphones = [];
        this.tablets = [];
        this.ereaders = [];
        this.deviceIndex = new Map();
    }

    async loadAllDevices(monitorPath, phonePath, tabletPath, ereaderPath) {
        await Promise.all([
            this.loadMonitors(monitorPath),
            this.loadSmartphones(phonePath),
            this.loadTablets(tabletPath),
            this.loadEReaders(ereaderPath)
        ]);
        this._buildDeviceIndex();
    }

    _buildDeviceIndex() {
        this.deviceIndex.clear();
        ScreenDeviceManager.TYPE_CONFIG.forEach(({list, idField, type}) => {
            this[list].forEach(d => {
                this.deviceIndex.set(d[idField], {device: d, type});
            });
        });
    }

    async loadMonitors(csvPath = DEVICE_FILES[0]) {
        await this.loadDeviceType(csvPath, 'monitors');
    }

    async loadSmartphones(csvPath = DEVICE_FILES[1]) {
        await this.loadDeviceType(csvPath, 'smartphones');
    }

    async loadTablets(csvPath = DEVICE_FILES[2]) {
        await this.loadDeviceType(csvPath, 'tablets');
    }

    async loadEReaders(csvPath = DEVICE_FILES[3]) {
        await this.loadDeviceType(csvPath, 'ereaders');
    }

    async loadDeviceType(csvPath, type) {
        try {
            this[type] = await fetchCSV(csvPath);
        } catch (error) {
            console.error(`Error loading ${type}:`, error);
        }
    }

    getDevice(deviceName, type = 'all') {
        const entry = this.deviceIndex.get(deviceName);
        if (!entry) return null;
        return type === 'all' || entry.type === type ? entry.device : null;
    }

    getDevicesBySize(minInches, maxInches, type = 'all') {
        const results = [];

        ScreenDeviceManager.TYPE_CONFIG.forEach(({list, type: t}) => {
            if (type !== 'all' && type !== t) return;
            this[list].forEach(d => {
                const size = d.screen_size_inches;
                if (size >= minInches && size <= maxInches) results.push(d);
            });
        });

        return results;
    }

    getPixelDensity(deviceName) {
        const device = this.getDevice(deviceName);
        return device ? device.ppi : null;
    }

    calculateDPI(screenSizeInches, resolutionWidth, resolutionHeight) {
        const diagonal = Math.sqrt(resolutionWidth ** 2 + resolutionHeight ** 2);
        return Math.round(diagonal / screenSizeInches);
    }
}

// Usage:
// const devices = new ScreenDeviceManager();
// await devices.loadAllDevices('../devices/monitors.csv', '../devices/smartphones.csv', '../devices/tablets.csv', '../devices/ereaders.csv');
// const iphone = devices.getDevice('iPhone 15 Pro Max');
// const tablets7to10 = devices.getDevicesBySize(7, 10, 'tablet');
