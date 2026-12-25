/**
 * PC cabang: petunjuk "Tambahkan ke layar utama" sampai staf menutupnya di perangkat itu.
 */
export const DISMISS_KEY = 'clinicos.homeScreenTipDismissed';

export function initHomeScreenTip(tip, storage = globalThis.localStorage) {
    if (storage.getItem(DISMISS_KEY) === '1' || globalThis.matchMedia?.('(display-mode: standalone)').matches) {
        return;
    }

    tip.classList.remove('hidden');
    tip.querySelector('[data-home-screen-tip-dismiss]')?.addEventListener('click', () => {
        storage.setItem(DISMISS_KEY, '1');
        tip.classList.add('hidden');
    });
}

const tip = typeof document !== 'undefined' ? document.querySelector('[data-home-screen-tip]') : null;

if (tip) {
    initHomeScreenTip(tip);
}
