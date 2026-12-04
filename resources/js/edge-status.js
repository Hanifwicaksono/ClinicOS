/**
 * Staff Web <-> Edge Node: memantau koneksi Cloud/LAN lewat /edge/status.
 * - Indikator koneksi dan badge pending sync diperbarui tanpa reload.
 * - Bila server LAN tidak terjangkau, polling dipercepat untuk reconnect.
 * - Saat tersambung kembali, event `clinicos:edge-reconnected` dikirim agar
 *   daftar antrean dimuat ulang dari server (kesesuaian antrean).
 */

export const ONLINE_INTERVAL_MS = 15000;
export const RECONNECT_INTERVAL_MS = 5000;

export function deriveEdgeState(result) {
    if (! result?.ok) {
        return 'lan-lost';
    }

    if (result.data?.mode !== 'edge') {
        return 'cloud';
    }

    return result.data.wan_online === false ? 'edge-offline' : 'edge-online';
}

function parseJson(element, name) {
    try {
        return JSON.parse(element.dataset[name] ?? '{}');
    } catch {
        return {};
    }
}

export function renderIndicator(indicator, state) {
    const labels = parseJson(indicator, 'edgeLabels');
    const tones = parseJson(indicator, 'edgeTones');
    const dots = parseJson(indicator, 'edgeDots');
    const previous = indicator.dataset.edgeState;

    if (tones[previous]) {
        indicator.classList.remove(...tones[previous].split(' '));
    }

    if (tones[state]) {
        indicator.classList.add(...tones[state].split(' '));
    }

    const dot = indicator.querySelector('[data-edge-dot]');

    if (dot && dots[previous] && dots[state]) {
        dot.classList.replace(dots[previous], dots[state]);
    }

    const [title, description] = labels[state] ?? [];
    const titleElement = indicator.querySelector('[data-edge-title]');
    const descriptionElement = indicator.querySelector('[data-edge-description]');

    if (titleElement && title) {
        titleElement.textContent = title;
    }

    if (descriptionElement && description) {
        descriptionElement.textContent = description;
    }

    indicator.dataset.edgeState = state;
}

export function renderBadge(badge, data) {
    if (! badge || ! data) {
        return;
    }

    const pending = Number(data.pending ?? 0);
    const conflict = Number(data.conflict ?? 0);
    const stale = Boolean(data.is_stale);

    badge.querySelector('[data-edge-pending-count]').textContent = String(pending);
    badge.querySelector('[data-edge-conflict-count]').textContent = String(conflict);
    badge.querySelector('[data-edge-pending-wrap]')?.classList.toggle('hidden', pending === 0);
    badge.querySelector('[data-edge-conflict-wrap]').classList.toggle('hidden', conflict === 0);
    badge.querySelector('[data-edge-stale]').classList.toggle('hidden', ! stale);
    badge.classList.toggle('hidden', pending === 0 && conflict === 0 && ! stale);
}

export function installEdgeStatus(root = document, {
    fetchImpl = (...args) => fetch(...args),
    setTimer = (callback, delay) => window.setTimeout(callback, delay),
    dispatch = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail })),
} = {}) {
    const indicator = root.querySelector('[data-edge-indicator][data-edge-status-url]');

    if (! indicator || indicator.dataset.edgeBooted === 'true') {
        return null;
    }

    indicator.dataset.edgeBooted = 'true';

    const badge = root.querySelector('[data-edge-pending-badge]');
    const controller = { state: indicator.dataset.edgeState, stopped: false, checks: 0 };

    async function check() {
        // Halaman sudah berganti (wire:navigate): hentikan polling lama.
        if (controller.stopped || indicator.isConnected === false) {
            return controller.state;
        }

        controller.checks += 1;
        let result;

        try {
            const response = await fetchImpl(indicator.dataset.edgeStatusUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            result = { ok: response.ok, data: response.ok ? await response.json() : null };
        } catch {
            result = { ok: false, data: null };
        }

        const next = deriveEdgeState(result);
        const wasLost = controller.state === 'lan-lost';

        if (next !== controller.state) {
            renderIndicator(indicator, next);
            dispatch('clinicos:edge-state', { state: next });
        }

        if (wasLost && next !== 'lan-lost') {
            dispatch('clinicos:edge-reconnected', { state: next });
        }

        controller.state = next;
        renderBadge(badge, result.data);
        setTimer(check, next === 'lan-lost' ? RECONNECT_INTERVAL_MS : ONLINE_INTERVAL_MS);

        return next;
    }

    controller.check = check;
    controller.stop = () => { controller.stopped = true; };
    setTimer(check, ONLINE_INTERVAL_MS);

    return controller;
}

if (typeof document !== 'undefined') {
    const boot = () => installEdgeStatus(document);

    document.addEventListener('DOMContentLoaded', boot);
    document.addEventListener('livewire:navigated', boot);
}
