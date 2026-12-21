import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Seconds left until game.turnEndsAt, corrected for the difference between
 * this device's clock and the server's (Chromebook clocks are often off).
 */
export function useCountdown(game) {
    const now = ref(Date.now());
    const timer = setInterval(() => (now.value = Date.now()), 250);
    onBeforeUnmount(() => clearInterval(timer));

    let offset = 0;
    let seenServerNow = null;

    return computed(() => {
        const g = game();
        if (!g.turnEndsAt) return null;
        if (g.serverNow !== seenServerNow) {
            seenServerNow = g.serverNow;
            offset = g.serverNow - Date.now();
        }
        return Math.max(0, Math.ceil((g.turnEndsAt - (now.value + offset)) / 1000));
    });
}

export const clock = (seconds) => `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
