import { test } from 'node:test';
import assert from 'node:assert/strict';
import { page } from './helpers.js';

const frame = (window) => new Promise((resolve) => window.requestAnimationFrame(() => resolve()));

test('overlib shows the HTML of the page and hides it with nd', () => {
    const window = page('', { scripts: ['tooltip.js'] });
    window.overlib('<b>Metal</b>');
    const box = window.document.getElementById('overDiv');
    assert.equal(box.hidden, false);
    assert.equal(box.querySelector('b').textContent, 'Metal');
    window.nd();
    assert.equal(box.hidden, true);
});

test('the CAPTION is shown as text, never as markup', () => {
    const window = page('', { scripts: ['tooltip.js'] });
    window.overlib('body', window.CAPTION, '<img src="x">Title');
    const caption = window.document.querySelector('#overDiv .xn-tooltip-caption');
    assert.equal(caption.textContent, '<img src="x">Title');
    assert.equal(window.document.querySelector('#overDiv img'), null);
});

test('data-tooltip shows its text, not markup', () => {
    const window = page('<a id="a" data-tooltip="<i>x</i>">a</a>', { scripts: ['tooltip.js'] });
    window.document.getElementById('a').dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));
    const box = window.document.getElementById('overDiv');
    assert.equal(box.textContent, '<i>x</i>');
    assert.equal(box.querySelector('i'), null);
});

test('mouse moves are placed once per frame: one layout read for many events', async () => {
    const window = page('', { scripts: ['tooltip.js'] });
    Object.defineProperty(window.document.documentElement, 'clientWidth', { value: 1000 });
    Object.defineProperty(window.document.documentElement, 'clientHeight', { value: 800 });
    window.overlib('text');
    let reads = 0;
    const box = window.document.getElementById('overDiv');
    Object.defineProperty(box, 'offsetWidth', { get: () => { reads++; return 100; } });
    for (let x = 0; x < 10; x++) {
        window.document.dispatchEvent(new window.MouseEvent('mousemove', { clientX: x * 10, clientY: 5 }));
    }
    assert.equal(reads, 0);
    await frame(window);
    assert.equal(reads, 1);
    assert.equal(box.style.left, `${90 + 10}px`);
});
