/*
 * Live resource bar (templates/OpenGame/topnav.tpl).
 *
 * The server values are read every 30 seconds from index.php?page=resources_json, which only
 * reads what the background worker stored (src/Game/Planet/ResourceWorker.php); in between,
 * the gains are estimated every second from the production per second, as the worker counts
 * them: no growth above the storage limit, never below zero. A hidden tab sends no request.
 */
(() => {
    'use strict';

    const REFRESH_MS = 30000;
    const TICK_MS = 1000;
    const RED = '#FF0000';

    const table = document.getElementById('resources');
    if (!table || !table.dataset.resources) {
        return;
    }
    const planet = Number(table.dataset.planet);
    const cells = {};
    table.querySelectorAll('[data-resource]').forEach((cell) => { cells[cell.dataset.resource] = cell; });

    const finite = (value) => typeof value === 'number' && Number.isFinite(value);
    // Every value the bar computes with must be a number: otherwise "NaN" would be shown.
    const validResources = (resources) => resources !== null && typeof resources === 'object'
        && Object.values(resources).every((r) => r !== null && finite(r.amount) && finite(r.rate) && finite(r.max));
    const validEnergy = (energy) => energy !== null && typeof energy === 'object' && finite(energy.available) && finite(energy.max);

    let state;
    try {
        state = JSON.parse(table.dataset.resources);
    } catch {
        return;
    }
    // The server values stay shown when the estimate cannot be made.
    if (!validResources(state)) {
        return;
    }
    let stateTime = Date.now();

    // Same format as Format::number(): floor, dots between thousands.
    const format = (value) => Math.floor(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    const show = (cell, text, red) => {
        if (!cell) {
            return;
        }
        if (!red) {
            cell.textContent = text;
            return;
        }
        const font = document.createElement('font');
        font.color = RED;
        font.textContent = text;
        cell.replaceChildren(font);
    };

    const estimate = (resource, seconds) => {
        // Full storage: the resource is no longer produced.
        if (resource.amount >= resource.max) {
            return resource.amount;
        }
        return Math.max(0, Math.min(resource.max, resource.amount + resource.rate * seconds));
    };

    const render = () => {
        const seconds = (Date.now() - stateTime) / 1000;
        for (const [type, resource] of Object.entries(state)) {
            const amount = estimate(resource, seconds);
            show(cells[type], format(amount), amount > resource.max);
        }
    };

    const refresh = async () => {
        // Hidden tab: no request, the bar is refreshed when it is shown again.
        if (document.hidden) {
            return;
        }
        try {
            const response = await fetch('index.php?page=resources_json', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok || !(response.headers.get('Content-Type') ?? '').includes('application/json')) {
                return;
            }
            const data = await response.json();
            // Another planet was selected in another tab: this page keeps its own.
            // An incomplete answer is ignored: the estimate goes on until the next refresh.
            if (data === null || data.planet !== planet || !validResources(data.resources) || !validEnergy(data.energy)) {
                return;
            }
            state = data.resources;
            // The amounts are those of the worker's last pass, age seconds ago.
            stateTime = Date.now() - (finite(data.age) && data.age > 0 ? Math.min(data.age, 3600) * 1000 : 0);
            const energy = data.energy;
            show(cells.energy, `${format(energy.available)}/${format(energy.max)}`, energy.available < 0);
            render();
        } catch {
            // Network error: keep estimating until the next refresh.
        }
    };

    setInterval(render, TICK_MS);
    setInterval(refresh, REFRESH_MS);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && Date.now() - stateTime >= REFRESH_MS) {
            refresh();
        }
    });
})();
