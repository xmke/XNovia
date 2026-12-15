import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { page } from './helpers.js';

const SOURCE = readFileSync(new URL('../../scripts/resources.js', import.meta.url), 'utf8');
const STATE = { metal: { amount: 1000, rate: 1, max: 10000 }, crystal: { amount: 10000, rate: 1, max: 10000 } };

// Resource bar with timers and fetch under the test's control.
function bar(state = STATE, answer = null, actions = '') {
    const json = JSON.stringify(state).replace(/"/g, '&quot;');
    const window = page(`<table id="resources" data-planet="1" data-resources="${json}"><tr>
        <td data-resource="metal">1.000</td><td data-resource="crystal">10.000</td><td data-resource="energy">0/0</td></tr></table>${actions}`);
    const timers = {};
    window.setInterval = (callback, ms) => { timers[ms] = callback; };
    let now = 0;
    window.Date.now = () => now;
    window.fetch = async () => ({
        ok: true,
        headers: { get: () => 'application/json' },
        json: async () => answer,
    });
    window.eval(SOURCE);
    const text = (type) => window.document.querySelector(`[data-resource="${type}"]`).textContent;
    return { window, text, tick: (seconds) => { now += seconds * 1000; return timers[1000]?.(); }, refresh: () => timers[30000]() };
}

test('building turns green at the exact threshold and locks again after a debit', async () => {
    const { window, tick, refresh } = bar({ metal: { amount: 7500, rate: 0.5, max: 10000 } },
        { planet: 1, resources: STATE, energy: { available: 0, max: 0 } },
        `<button disabled data-buy-cost='{"metal":8000}'><font color="#FF0000">Construire</font></button>`);
    const button = window.document.querySelector('button');
    tick(999);
    assert.ok(button.disabled);
    tick(1);
    assert.equal(button.disabled, false);
    assert.equal(button.firstChild.color, '#00FF00');
    await refresh();
    assert.ok(button.disabled);
    assert.equal(button.firstChild.color, '#FF0000');
});

test('research checks every stock and maximum energy, leaving hard locks alone', async () => {
    const { window, tick, refresh } = bar(STATE,
        { planet: 1, resources: STATE, energy: { available: -5, max: 300000 } },
        `<button disabled data-buy-cost='{"metal":1001,"crystal":10000,"energy_max":300000}'><font>Recherche</font></button>
         <button disabled>Laboratoire occupé</button>`);
    const [research, locked] = window.document.querySelectorAll('button');
    tick(1);
    assert.ok(research.disabled);
    await refresh();
    assert.ok(research.disabled);
    tick(1);
    assert.equal(research.disabled, false);
    assert.ok(locked.disabled);
});

function unitRow(limit) {
    return `<table><tr><td><input id="fmenge:204" name="fmenge[204]" disabled value="0">
        <button type="button" disabled data-click="set-value" data-unit-limit="${limit}"
            data-buy-cost='{"metal":100,"crystal":50}'><font color="#FF0000">max (0)</font></button>
        </td></tr></table>`;
}

test('shipyard max follows the limiting resource, fills on click and preserves manual input', async () => {
    const { window, tick, refresh } = bar({
        metal: { amount: 99.5, rate: 0.5, max: 10000 },
        crystal: { amount: 155, rate: 0, max: 10000 },
    }, { planet: 1, resources: { ...STATE, crystal: { amount: 49, rate: 0, max: 100 } },
        energy: { available: 0, max: 0 } }, unitRow(1000));
    window.eval(readFileSync(new URL('../../scripts/actions.js', import.meta.url), 'utf8'));
    const input = window.document.querySelector('input');
    const button = window.document.querySelector('button');
    tick(1);
    assert.equal(button.textContent, 'max (1)');
    assert.equal(button.firstChild.color, '#00FF00');
    assert.equal(input.disabled, false);
    input.value = '2';
    tick(1000);
    assert.equal(input.value, '2');
    assert.equal(button.textContent, 'max (3)');
    button.firstChild.click();
    assert.equal(input.value, '3');
    await refresh();
    assert.equal(button.textContent, 'max (0)');
    assert.equal(button.firstChild.color, '#FF0000');
    assert.ok(input.disabled && button.disabled);
});

test('defense max respects the remaining room and order limit', () => {
    for (const limit of [1, 4, 9]) {
        const { window, tick } = bar(STATE, null, unitRow(limit));
        tick(100);
        assert.equal(window.document.querySelector('button').textContent, `max (${limit})`);
    }
});

test('the bar estimates the gains and stops at the capacity', () => {
    const { text, tick } = bar();
    tick(10);
    assert.equal(text('metal'), '1.010');
    assert.equal(text('crystal'), '10.000');
});

for (const [name, answer] of [
    ['an answer without the storage capacity', { planet: 1, resources: { metal: { amount: 2000, rate: 1 } }, energy: { available: 0, max: 0 } }],
    ['an answer without energy', { planet: 1, resources: { metal: { amount: 2000, rate: 1, max: 10000 } } }],
    ['a non numeric value', { planet: 1, resources: { metal: { amount: '2000', rate: 1, max: 10000 } }, energy: { available: 0, max: 0 } }],
    ['an empty answer', null],
]) {
    test(`${name} is ignored, never shown as NaN`, async () => {
        const { text, tick, refresh } = bar(STATE, answer);
        await refresh();
        tick(5);
        assert.equal(text('metal'), '1.005');
        assert.doesNotMatch(text('energy'), /NaN/);
    });
}

test('a valid answer replaces the estimate', async () => {
    const { text, tick, refresh } = bar(STATE, { planet: 1, resources: { metal: { amount: 2000, rate: 1, max: 10000 } }, energy: { available: 5, max: 10 } });
    await refresh();
    tick(0);
    assert.equal(text('metal'), '2.000');
    assert.equal(text('energy'), '5/10');
});

test('an unreadable starting state leaves the server values', () => {
    const window = page('<table id="resources" data-planet="1" data-resources="{oops"><tr><td data-resource="metal">1.000</td></tr></table>');
    const timers = [];
    window.setInterval = (callback) => timers.push(callback);
    window.eval(SOURCE);
    assert.equal(timers.length, 0);
    assert.equal(window.document.querySelector('[data-resource="metal"]').textContent, '1.000');
});

test('Resources waits for server balances and colors production settings', async () => {
    const answer = { planet: 1, resources: STATE, energy: { available: 0, max: 0 } };
    const { window, tick, text } = bar(STATE, answer, `
        <form id="production-settings"><select><option>100</option><option>60</option>
        <option>30</option><option>0</option></select></form>
        <span data-storage="metal"></span><div data-fill="metal"></div><font data-capacity="metal">10 k</font>`);
    const select = window.document.querySelector('select');
    assert.equal(select.style.backgroundColor, 'lime');
    select.value = '30';
    select.dispatchEvent(new window.Event('change'));
    assert.equal(select.style.color, 'white');
    assert.equal(select.options[1].style.backgroundColor, 'yellow');
    assert.equal(select.options[3].style.backgroundColor, 'black');
    answer.resources = { ...STATE, metal: { ...STATE.metal, amount: 2500 } };
    const request = tick(5);
    assert.equal(text('metal'), '1.000');
    await request;
    assert.equal(text('metal'), '2.500');
    assert.equal(window.document.querySelector('[data-storage]').textContent, '25%');
});
