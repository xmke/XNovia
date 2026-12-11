import { test } from 'node:test';
import assert from 'node:assert/strict';
import { page } from './helpers.js';

const script = (origin) => (document) => {
    const element = document.createElement('script');
    element.dataset.origin = origin;
    element.dataset.token = 'tok';
    return element;
};

test('a malformed data-origin keeps the page working with the default origin', () => {
    const window = page('<form id="galaxy_form"><input id="auto"></form>', { scripts: ['galaxy.js'], currentScript: script('{not json') });
    assert.equal(typeof window.doit, 'function');
    assert.equal(typeof window.galaxy_submit, 'function');
});

test('doit posts the origin, the target and the CSRF token', async () => {
    const window = page('', { scripts: ['galaxy.js'], currentScript: script('{"galaxy":2,"system":30,"planet":4,"type":1}') });
    let sent;
    window.fetch = async (url, options) => { sent = { url, body: options.body }; return { text: async () => '600;sent|3 10 2 0' }; };
    await window.doit(6, 2, 31, 7, 1, 5);
    assert.equal(sent.url, 'index.php?page=fleet_ajax&action=send');
    assert.equal(sent.body.get('thissystem'), '30');
    assert.equal(sent.body.get('csrf_token'), 'tok');
    assert.equal(sent.body.get('ship210'), '5');
});
