/**
 * Halaman "Mode offline": status PC tiap cabang diperbarui tanpa reload.
 */
export const POLL_INTERVAL_MS = 10000;

export function startOfflineCards(container, fetcher = fetch) {
    const refresh = async () => {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetcher(container.dataset.offlineCardsUrl, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });

            if (response.ok) {
                container.innerHTML = await response.text();
            }
        } catch {
            // Tetap tampilkan status terakhir; dicoba lagi di putaran berikutnya.
        }
    };

    return setInterval(refresh, POLL_INTERVAL_MS);
}

const container = typeof document !== 'undefined' ? document.querySelector('[data-offline-cards]') : null;

if (container) {
    startOfflineCards(container);
}
