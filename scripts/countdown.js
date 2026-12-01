/*
 * Countdowns of the game pages (constructions, research, fleets, jump gate).
 *
 * xnCountdown(id, seconds[, doneHtml]) shows the time left as h:mm:ss in the element
 * and, once it has elapsed, "-" or the given HTML.
 */
(() => {
    'use strict';

    const format = (seconds) => {
        const pad = (value) => String(value).padStart(2, '0');
        return `${Math.floor(seconds / 3600)}:${pad(Math.floor(seconds / 60) % 60)}:${pad(seconds % 60)}`;
    };

    const run = (element, seconds, doneHtml) => {
        const end = Date.now() + Number(seconds) * 1000;
        const tick = () => {
            const left = Math.round((end - Date.now()) / 1000);
            if (left < 0) {
                if (doneHtml === undefined) {
                    element.textContent = '-';
                } else {
                    element.innerHTML = doneHtml;
                }
                return;
            }
            element.textContent = format(left);
            setTimeout(tick, 1000);
        };
        tick();
    };

    window.xnCountdown = (id, seconds, doneHtml) => {
        const element = document.getElementById(id);
        if (element !== null) {
            run(element, seconds, doneHtml);
        } else if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => window.xnCountdown(id, seconds, doneHtml), { once: true });
        }
    };
})();
