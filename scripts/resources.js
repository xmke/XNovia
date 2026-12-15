/*
 * Live resource bar (templates/OpenGame/topnav.tpl).
 *
 * On Resources, use only server snapshots every second. On other pages,
 * the server values are read every 30 seconds from index.php?page=resources_json, which only
 * reads projected SQL balances (src/Game/Planet/LiveResources.php). Between requests,
 * the gains are estimated every second from the production per second, as MySQL counts
 * them: no growth above the storage limit, never below zero. A hidden tab sends no request.
 */
(() => {
    'use strict';

    const settings = document.getElementById('production-settings');
    const REFRESH_MS = settings ? 1000 : 30000;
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

    const storage = Array.from(document.querySelectorAll('[data-storage]'), (cell) => {
        const type = cell.dataset.storage;
        const fill = document.querySelector(`[data-fill="${type}"]`);
        const capacity = document.querySelector(`[data-capacity="${type}"]`);
        return () => {
            const resource = state[type];
            if (!resource || resource.max <= 0) return;
            const percent = resource.amount / resource.max * 100;
            const width = Math.floor(percent * 2.5);
            cell.textContent = Math.floor(percent) + '%';
            fill.style.width = Math.min(250, width) + 'px';
            fill.style.backgroundColor = width > 250 ? '#C00000' : width > 200 ? '#C0C000' : '#00C000';
            capacity.color = percent > 100 ? RED : '#00ff00';
            const label = format(resource.max / 1000);
            if (capacity.firstChild) capacity.firstChild.textContent = capacity.textContent.replace(/^[0-9.]+/, label);
        };
    });

    const render = () => {
        const seconds = (Date.now() - stateTime) / 1000;
        const balances = { energy_max: energyMax };
        for (const [type, resource] of Object.entries(state)) {
            const amount = settings ? resource.amount : estimate(resource, seconds);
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

    let pending = false;
    let reportDirty = false;
    const refresh = async () => {
        // Hidden tab: no request, the bar is refreshed when it is shown again.
        if (document.hidden || pending) {
            return;
        }
        pending = true;
        try {
            const signal = settings ? AbortSignal.timeout(5000) : undefined;
            const response = await fetch('index.php?page=resources_json', { signal, credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok || !(response.headers.get('Content-Type') ?? '').includes('application/json')) {
                return;
            }
            const data = await response.json();
            // Another planet was selected in another tab: this page keeps its own.
            // Ignore incomplete snapshots.
            if (data === null || data.planet !== planet || !validResources(data.resources) || !validEnergy(data.energy)
                || (settings && Object.keys(state).some((type) => !data.resources[type]))) {
                return;
            }
            reportDirty ||= settings && (energyMax !== data.energy.max || Object.keys(state).some((type) =>
                state[type].rate !== data.resources[type]?.rate || state[type].max !== data.resources[type]?.max));
            state = data.resources;
            // Live SQL balances already include production up to the query.
            stateTime = Date.now() - (finite(data.age) && data.age > 0 ? Math.min(data.age, 3600) * 1000 : 0);
            const energy = data.energy;
            energyMax = energy.max;
            show(cells.energy, `${format(energy.available)}/${format(energy.max)}`, energy.available < 0);
            render();
            storage.forEach((update) => update());
            if (reportDirty) {
                const report = await fetch('index.php?page=resources', { signal, cache: 'no-store' });
                if (!report.ok) return;
                const doc = new DOMParser().parseFromString(await report.text(), 'text/html');
                const form = doc.getElementById('production-settings');
                if (!form || Number(doc.getElementById('resources')?.dataset.planet) !== planet) return;
                for (const select of settings.querySelectorAll('select')) {
                    const next = form.elements.namedItem(select.name);
                    if (next && select.selectedOptions[0].defaultSelected === false) next.value = select.value;
                }
                settings.replaceChildren(...form.childNodes);
                document.getElementById('production-periods').replaceWith(doc.getElementById('production-periods'));
                reportDirty = false;
                colorSettings();
            }
        } catch {
            // Keep the last snapshot on Resources.
        } finally {
            pending = false;
        }
    };

    if (!settings) setInterval(render, TICK_MS);
    setInterval(refresh, REFRESH_MS);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && (settings || Date.now() - stateTime >= REFRESH_MS)) {
            refresh();
        }
    });
})();
