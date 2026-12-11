import { test } from 'node:test';
import assert from 'node:assert/strict';
import { navigable, page } from './helpers.js';

const click = (window, id) => window.document.getElementById(id).dispatchEvent(new window.MouseEvent('click', { bubbles: true, cancelable: true }));

test('navigate goes to a page of the game', () => {
    const { window, attempts } = navigable('<button id="b" data-click="navigate" data-href="index.php?page=reg">go</button><button id="h" data-click="navigate" data-href="#top">top</button>', ['actions.js']);
    click(window, 'b');
    assert.equal(attempts.length, 1);
    click(window, 'h');
    assert.equal(window.location.href, 'http://localhost/index.php#top');
});

test('navigate takes the value of a select', () => {
    const { window, attempts } = navigable('<select id="s" data-change="navigate"><option value="index.php?cp=1">1</option></select>', ['actions.js']);
    window.document.getElementById('s').dispatchEvent(new window.Event('change', { bubbles: true }));
    assert.equal(attempts.length, 1);
});

for (const href of ['javascript:alert(1)', 'https://evil.example/', '//evil.example/x', 'data:text/html,x']) {
    test(`navigate refuses ${href}`, () => {
        const { window, attempts } = navigable(`<button id="b" data-click="navigate" data-href="${href}">go</button>`, ['actions.js']);
        window.console.warn = () => {};
        click(window, 'b');
        assert.deepEqual(attempts, []);
        assert.equal(window.location.href, 'http://localhost/index.php');
    });
}

test('popup opens only pages of the game', () => {
    const window = page('<a id="ok" href="index.php?page=combat_report&report=ab1" data-click="popup">r</a><a id="ko" href="https://evil.example/" data-click="popup">x</a>', { scripts: ['actions.js'] });
    const opened = [];
    window.open = (url) => { opened.push(url); return null; };
    click(window, 'ok');
    click(window, 'ko');
    assert.deepEqual(opened, ['http://localhost/index.php?page=combat_report&report=ab1']);
});

test('only the listed page functions can be called', () => {
    const window = page('<button id="b" data-click="alert">x</button>', { scripts: ['actions.js'] });
    let called = false;
    window.alert = () => { called = true; };
    window.console.warn = () => {};
    click(window, 'b');
    assert.equal(called, false);
});

test('popup without address opens nothing', () => {
    const window = page('<a id="p" data-click="popup">r</a>', { scripts: ['actions.js'] });
    const opened = [];
    window.open = (url) => { opened.push(url); return null; };
    click(window, 'p');
    assert.deepEqual(opened, []);
});
