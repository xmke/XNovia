import assert from 'node:assert/strict';
import test from 'node:test';
import { page } from './helpers.js';

test('the live clock substitutes named arguments in catalog order', () => {
    const window = page('<div id="clock" data-template="{time} le {date}"></div>', { scripts: ['time.js'] });
    try {
        window.dispatchEvent(new window.Event('DOMContentLoaded'));
        assert.match(window.document.getElementById('clock').textContent, /^\d{2}:\d{2}:\d{2} le \d{2}\/\d{2}\/\d{4}$/);
    } finally {
        window.close();
    }
});
