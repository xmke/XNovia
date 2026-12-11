import { test } from 'node:test';
import assert from 'node:assert/strict';
import { page } from './helpers.js';

test('the scripts are loaded in the page window', () => {
    const window = page('<form><textarea name="text">abcdef</textarea></form><span id="cntChars"></span>', { scripts: ['cntchar.js'] });
    window.cntchar(3);
    assert.equal(window.document.forms[0].elements.text.value, 'abc');
    assert.equal(window.document.getElementById('cntChars').textContent, '3');
});
