/*
 * Live resource bar (templates/OpenGame/topnav.tpl).
 *
 * The server values are read every 30 seconds from index.php?page=resources_json, which only
 * reads projected SQL balances (src/Game/Planet/LiveResources.php). Between requests,
 * the gains are estimated every second from the production per second, as MySQL counts
 * them: no growth above the storage limit, never below zero. A hidden tab sends no request.
 */
(() => {
    'use strict';

    const REFRESH_MS = 30000;
    const settings = document.getElementById('production-settings');
    const paint = (element) => {
        const percent = Number(element.value);
        element.style.backgroundColor = percent === 0 ? 'black' : percent <= 30 ? '#bc1717' : percent <= 60 ? 'yellow' : 'lime';
        element.style.color = percent <= 30 ? 'white' : 'black';
    };
    const colorSettings = () => settings?.querySelectorAll('select').forEach((select) => {
        Array.from(select.options).forEach(paint);
        paint(select);
        select.addEventListener('change', () => paint(select));
    });
    colorSettings();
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
    let energyMax = Number(table.dataset.energyMax);
    const actions = Array.from(document.querySelectorAll('button[data-buy-cost]'), (button) => {
        const costs = Object.entries(JSON.parse(button.dataset.buyCost)).filter(([, cost]) => cost > 0);
        const row = button.closest('tr');
        const details = row ? row.querySelectorAll('[data-price], [data-rest]') : [];
        const input = button.hasAttribute('data-unit-limit') ? row.querySelector('input[name^="fmenge["]') : null;
        return { button, costs, details, input };
    });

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
        const balances = { energy_max: energyMax };
        for (const [type, resource] of Object.entries(state)) {
            const amount = estimate(resource, seconds);
            balances[type] = Math.floor(amount);
            show(cells[type], format(amount), amount > resource.max);
        }
        for (const { button, costs, details, input } of actions) {
            let ready = costs.every(([type, cost]) => balances[type] >= cost);
            if (input) {
                let max = costs.length ? Number(button.dataset.unitLimit) : 0;
                for (const [type, cost] of costs) {
                    max = Math.min(max, Math.floor((balances[type] ?? 0) / cost));
                }
                ready = max > 0;
                if (button.dataset.currentMax !== String(max)) {
                    button.dataset.currentMax = String(max);
                    button.dataset.args = JSON.stringify([input.id, String(max)]);
                    button.querySelector('font').textContent = 'max (' + format(max) + ')';
                    input.disabled = !ready;
                }
            }
            if (button.disabled === ready) {
                button.disabled = !ready;
                button.querySelector('font').color = ready ? '#00FF00' : RED;
            }
            for (const node of details) {
                const type = node.dataset.price || node.dataset.rest;
                if (!finite(balances[type])) continue;
                const remainder = balances[type] - Number(node.dataset.amount);
                if (node.dataset.price) {
                    node.style.color = remainder < 0 ? 'red' : 'lime';
                    node.title = remainder < 0 ? format(remainder) : '';
                } else {
                    node.style.color = remainder < 0 ? 'rgb(127, 95, 96)' : 'rgb(95, 127, 108)';
                    node.textContent = format(remainder);
                }
            }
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
            // Live SQL balances already include production up to the query.
            stateTime = Date.now() - (finite(data.age) && data.age > 0 ? Math.min(data.age, 3600) * 1000 : 0);
            const energy = data.energy;
            energyMax = energy.max;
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
