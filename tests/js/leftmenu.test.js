import { test } from 'node:test';
import assert from 'node:assert/strict';
import { page } from './helpers.js';

test('the mobile menu closes on Escape or an outside click', () => {
    const window = page(`<nav><button class="xn-menu-toggle" hidden aria-expanded="false">Menu</button>
        <div id="leftmenu"><a href="#">Overview</a></div></nav><main></main>`,
        { scripts: ['leftmenu.js'] });
    const doc = window.document;
    const toggle = doc.querySelector('button');
    assert.equal(toggle.hidden, false);
    toggle.click();
    assert.equal(toggle.getAttribute('aria-expanded'), 'true');
    doc.querySelector('a').focus();
    doc.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'Escape' }));
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(doc.activeElement, toggle);
    toggle.click();
    doc.querySelector('main').click();
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    window.close();
});
