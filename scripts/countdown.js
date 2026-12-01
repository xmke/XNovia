/*
 * Countdowns of the game pages (constructions, research, fleets, jump gate).
 *
 * xnCountdown(id, seconds[, doneHtml[, hideId]]) shows the time left as h:mm:ss in the element
 * and, once it has elapsed, "-" or the given HTML; the element hideId (e.g. a cancel button that
 * no longer applies) is hidden as soon as the time left reaches 0:00:00.
 */
(() => {
    'use strict';

    const format = (seconds) => {
        const pad = (value) => String(value).padStart(2, '0');
        return `${Math.floor(seconds / 3600)}:${pad(Math.floor(seconds / 60) % 60)}:${pad(seconds % 60)}`;
    };

    const run = (element, seconds, doneHtml, hideId) => {
        const end = Date.now() + Number(seconds) * 1000;
        const tick = () => {
            const left = Math.round((end - Date.now()) / 1000);
            // Hidden from 0:00:00 on: nothing is left to cancel once the time shown is zero.
            if (left <= 0) {
                const hidden = hideId ? document.getElementById(hideId) : null;
                if (hidden !== null) {
                    hidden.hidden = true;
                }
            }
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

    window.xnCountdown = (id, seconds, doneHtml, hideId) => {
        const element = document.getElementById(id);
        if (element !== null) {
            run(element, seconds, doneHtml, hideId);
        } else if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => window.xnCountdown(id, seconds, doneHtml, hideId), { once: true });
        }
    };
})();
