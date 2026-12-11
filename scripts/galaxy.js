/*
 * Galaxy view: system navigation and the quick fleet actions (espionage, recycling,
 * missiles) sent without leaving the page.
 *
 * The <script> tag carries the origin planet (data-origin, JSON) and the CSRF token
 * (data-token); a <meta name="fleet-csrf"> tag is read when the token is missing.
 */
(() => {
    'use strict';

    const script = document.currentScript;
    const token = script?.dataset.token || document.querySelector('meta[name="fleet-csrf"]')?.content || '';
    // A malformed data-origin must not stop the page: the defaults are used.
    const parsed = (() => {
        try {
            return JSON.parse(script?.dataset.origin || '{}');
        } catch {
            return {};
        }
    })();
    const origin = { galaxy: 1, system: 1, planet: 1, type: 1, ...parsed };

    window.galaxy_submit = (value) => {
        document.getElementById('auto').name = value;
        document.getElementById('galaxy_form').submit();
    };

    window.fenster ??= (url, name) => {
        window.open(url, name, 'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=640,height=480,top=0,left=0')?.focus();
    };

    const setText = (id, value) => {
        const element = document.getElementById(id);
        if (element !== null && value !== undefined) {
            element.textContent = value;
        }
    };

    // Latest results first, at most three lines.
    const addToTable = (info, result, cssClass) => {
        const row = document.getElementById('fleetstatusrow');
        const table = document.getElementById('fleetstatustable');
        if (row === null || table === null) {
            return;
        }
        row.style.display = '';
        if (table.rows.length > 2) {
            table.deleteRow(2);
        }
        const line = table.insertRow(0);
        line.insertCell().textContent = info;
        const status = document.createElement('span');
        status.className = cssClass;
        status.textContent = result;
        line.insertCell().append(status);
    };

    // Answer of fleet_ajax: "code;message|usedSlots probes recyclers missiles"
    const showResponse = (text) => {
        const [message = '', counters = ''] = text.split('|');
        const [, info = message] = message.split(';');
        const [slots, probes, recyclers, missiles] = counters.split(' ');
        addToTable(info, 'done', 'success');
        setText('slots', slots);
        setText('probes', probes);
        setText('recyclers', recyclers);
        setText('missiles', missiles);
    };

    window.doit = async (order, galaxy, system, planet, planettype, shipcount) => {
        const body = new URLSearchParams({
            thisgalaxy: origin.galaxy,
            thissystem: origin.system,
            thisplanet: origin.planet,
            thisplanettype: origin.type,
            mission: order,
            csrf_token: token,
            galaxy,
            system,
            planet,
            planettype,
        });
        if (Number(order) === 6) {
            body.set('ship210', shipcount);
        } else if (Number(order) === 7) {
            body.set('ship208', 1);
            body.set('ship203', 2);
        } else if (Number(order) === 8) {
            body.set('ship209', shipcount);
        }
        try {
            const response = await fetch('index.php?page=fleet_ajax&action=send', { method: 'POST', body, credentials: 'same-origin' });
            showResponse(await response.text());
        } catch (error) {
            addToTable(String(error), 'error', 'error');
        }
        return false;
    };
})();
