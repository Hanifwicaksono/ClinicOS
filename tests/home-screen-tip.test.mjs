import test from 'node:test';
import assert from 'node:assert/strict';
import { DISMISS_KEY, initHomeScreenTip } from '../resources/js/home-screen-tip.js';

function fakeTip() {
    const classes = new Set(['hidden']);
    let onClick = null;

    return {
        classes,
        click: () => onClick(),
        classList: { add: (name) => classes.add(name), remove: (name) => classes.delete(name) },
        querySelector: () => ({ addEventListener: (_event, handler) => { onClick = handler; } }),
    };
}

function memoryStorage() {
    const values = new Map();

    return { getItem: (key) => values.get(key) ?? null, setItem: (key, value) => values.set(key, value) };
}

test('tip shows until it is dismissed, then stays hidden on that device', () => {
    const storage = memoryStorage();
    const tip = fakeTip();

    initHomeScreenTip(tip, storage);
    assert.equal(tip.classes.has('hidden'), false);

    tip.click();
    assert.equal(tip.classes.has('hidden'), true);
    assert.equal(storage.getItem(DISMISS_KEY), '1');

    const again = fakeTip();
    initHomeScreenTip(again, storage);
    assert.equal(again.classes.has('hidden'), true);
});
