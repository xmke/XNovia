/*
 * Live clock of the overview page. The sentence comes from the data-template
 * attribute with named ICU arguments.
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
        const values = {date, time};
        clock.textContent = (clock.dataset.template || '{date} {time}').replace(/\{(date|time)\}/g, (_, key) => values[key]);
        setTimeout(update, 1000);
    };
    window.addEventListener('DOMContentLoaded', update);
})();
