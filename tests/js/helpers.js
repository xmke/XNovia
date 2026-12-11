// Loads the browser scripts of scripts/ in a jsdom window, as the pages do with <script src>.
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { Script } from 'node:vm';
import { JSDOM, VirtualConsole } from 'jsdom';

const SCRIPTS = fileURLToPath(new URL('../../scripts/', import.meta.url));

export function page(html = '', { scripts = [], url = 'http://localhost/index.php', currentScript, virtualConsole } = {}) {
    const dom = new JSDOM(`<!DOCTYPE html><html><body>${html}</body></html>`, { url, runScripts: 'outside-only', pretendToBeVisual: true, ...(virtualConsole && { virtualConsole }) });
    for (const name of scripts) {
        load(dom, name, currentScript);
    }
    return dom.window;
}

// The file name keeps the coverage of the real file; document.currentScript is set when given.
export function load(dom, name, currentScript) {
    const file = SCRIPTS + name;
    const context = dom.getInternalVMContext();
    if (currentScript) {
        Object.defineProperty(dom.window.document, 'currentScript', { configurable: true, get: () => currentScript(dom.window.document) });
    }
    new Script(readFileSync(file, 'utf8'), { filename: file }).runInContext(context);
    if (currentScript) {
        delete dom.window.document.currentScript;
    }
}

// Page whose navigations are recorded: jsdom only follows hash changes and reports the others.
export function navigable(html, scripts) {
    const attempts = [];
    const virtualConsole = new VirtualConsole();
    virtualConsole.on('jsdomError', (error) => {
        if (/navigation/i.test(error.message)) {
            attempts.push(error.message);
        }
    });
    return { window: page(html, { scripts, virtualConsole }), attempts };
}
