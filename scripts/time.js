/*
 * Live clock of the overview page. The sentence comes from the data-template
 * attribute ("%s" is replaced by the date, then by the time).
 */
(() => {
    'use strict';

    const pad = (value) => String(value).padStart(2, '0');
    const update = () => {
        const clock = document.getElementById('clock');
        if (clock === null) {
            return;
        }
        const now = new Date();
        const date = `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()}`;
        const time = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
        clock.textContent = (clock.dataset.template || '%s %s').replace('%s', date).replace('%s', time);
        setTimeout(update, 1000);
    };
    window.addEventListener('DOMContentLoaded', update);
})();
