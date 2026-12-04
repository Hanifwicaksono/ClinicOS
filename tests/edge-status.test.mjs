import test from 'node:test';
import assert from 'node:assert/strict';
import { deriveEdgeState, installEdgeStatus, ONLINE_INTERVAL_MS, RECONNECT_INTERVAL_MS } from '../resources/js/edge-status.js';

function classList() {
    const set = new Set();

    return {
        set,
        add: (...names) => names.forEach((name) => set.add(name)),
        remove: (...names) => names.forEach((name) => set.delete(name)),
        replace: (from, to) => { set.delete(from); set.add(to); },
        toggle: (name, force) => (force ? set.add(name) : set.delete(name)),
        contains: (name) => set.has(name),
    };
}

function element(extra = {}) {
    return { textContent: '', classList: classList(), dataset: {}, isConnected: true, ...extra };
}

function fixture(responses) {
    const labels = {
        cloud: ['Terhubung ke cloud', 'c'],
        'edge-online': ['Edge LAN · WAN terhubung', 'e'],
        'edge-offline': ['Edge LAN · WAN terputus', 'o'],
        'lan-lost': ['Server LAN tidak terjangkau', 'l'],
    };
    const tones = { cloud: 'tone-cloud', 'edge-online': 'tone-online', 'edge-offline': 'tone-offline', 'lan-lost': 'tone-lost' };
    const dots = { cloud: 'dot-cloud', 'edge-online': 'dot-online', 'edge-offline': 'dot-offline', 'lan-lost': 'dot-lost' };
    const children = { '[data-edge-dot]': element(), '[data-edge-title]': element(), '[data-edge-description]': element() };
    children['[data-edge-dot]'].classList.add('dot-online');
    const indicator = element({ querySelector: (selector) => children[selector] });
    Object.assign(indicator.dataset, {
        edgeState: 'edge-online',
        edgeStatusUrl: '/edge/status',
        edgeLabels: JSON.stringify(labels),
        edgeTones: JSON.stringify(tones),
        edgeDots: JSON.stringify(dots),
    });
    const badgeParts = { '[data-edge-pending-count]': element(), '[data-edge-conflict-count]': element(), '[data-edge-conflict-wrap]': element(), '[data-edge-stale]': element() };
    const badge = element({ querySelector: (selector) => badgeParts[selector] });
    const root = { querySelector: (selector) => (selector.startsWith('[data-edge-indicator]') ? indicator : badge) };
    const timers = [];
    const events = [];
    let call = 0;
    const fetchImpl = async () => {
        const next = responses[Math.min(call++, responses.length - 1)];

        if (next === 'network-error') {
            throw new TypeError('Failed to fetch');
        }

        return { ok: true, json: async () => next };
    };
    const controller = installEdgeStatus(root, {
        fetchImpl,
        setTimer: (callback, delay) => timers.push(delay),
        dispatch: (name, detail) => events.push({ name, detail }),
    });

    return { controller, indicator, children, badge, badgeParts, timers, events };
}

test('derives cloud, edge online/offline and lost LAN states', () => {
    assert.equal(deriveEdgeState({ ok: false }), 'lan-lost');
    assert.equal(deriveEdgeState({ ok: true, data: { mode: 'cloud' } }), 'cloud');
    assert.equal(deriveEdgeState({ ok: true, data: { mode: 'edge', wan_online: true } }), 'edge-online');
    assert.equal(deriveEdgeState({ ok: true, data: { mode: 'edge', wan_online: null } }), 'edge-online');
    assert.equal(deriveEdgeState({ ok: true, data: { mode: 'edge', wan_online: false } }), 'edge-offline');
});

test('WAN drop updates the indicator while the browser keeps working on LAN', async () => {
    const f = fixture([{ mode: 'edge', wan_online: false, pending: 3, conflict: 0, is_stale: false }]);

    assert.equal(await f.controller.check(), 'edge-offline');
    assert.equal(f.indicator.dataset.edgeState, 'edge-offline');
    assert.equal(f.children['[data-edge-title]'].textContent, 'Edge LAN · WAN terputus');
    assert.ok(f.children['[data-edge-dot]'].classList.contains('dot-offline'));
    assert.equal(f.badgeParts['[data-edge-pending-count]'].textContent, '3');
    assert.equal(f.badge.classList.contains('hidden'), false);
    assert.equal(f.timers.at(-1), ONLINE_INTERVAL_MS);
});

test('lost LAN polls faster and reconnect triggers a queue refresh', async () => {
    const f = fixture(['network-error', { mode: 'edge', wan_online: true, pending: 0, conflict: 0, is_stale: false }]);

    assert.equal(await f.controller.check(), 'lan-lost');
    assert.equal(f.timers.at(-1), RECONNECT_INTERVAL_MS);
    assert.equal(f.events.some((event) => event.name === 'clinicos:edge-reconnected'), false);

    assert.equal(await f.controller.check(), 'edge-online');
    assert.equal(f.timers.at(-1), ONLINE_INTERVAL_MS);
    assert.deepEqual(f.events.filter((event) => event.name === 'clinicos:edge-reconnected').map((event) => event.detail.state), ['edge-online']);
    assert.equal(f.badge.classList.contains('hidden'), true);
});

test('stops polling once the page is replaced by navigation', async () => {
    const f = fixture([{ mode: 'edge', wan_online: true }]);
    f.indicator.isConnected = false;
    const before = f.timers.length;

    await f.controller.check();

    assert.equal(f.timers.length, before);
});

test('does not install twice on the same indicator', () => {
    const f = fixture([{ mode: 'cloud' }]);
    const root = { querySelector: () => f.indicator };

    assert.equal(installEdgeStatus(root, { setTimer: () => {} }), null);
});
