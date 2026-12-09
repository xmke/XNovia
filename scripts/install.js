/*
 * Live log of the installation (install/index.php, form of step 1).
 *
 * The form is posted with progress=stream; the server answers one JSON object per line:
 *   {"type":"section","text":...}     heading
 *   {"type":"step","text":...}        a step starts: "  Creating table x......"
 *   {"type":"result","ok":bool}       it ends: "[OK]" or "[FAIL]"
 *   {"type":"end","ok":bool,"message":...}
 * Without JavaScript the form is posted as usual and the server answers with one page.
 */
(() => {
    'use strict';

    const log = document.getElementById('install-log');
    // The form sits in a table (ins_body.tpl): its rows are not its children, its fields are still its own.
    const form = document.querySelector('[data-install="form"] input[type="submit"]')?.form;
    if (!log || !form || !window.fetch || !window.TextDecoderStream) {
        return;
    }
    const WIDTH = 64;
    const message = document.getElementById('install-message');
    const rows = (name) => document.querySelectorAll(`[data-install="${name}"]`);
    const show = (name, visible) => rows(name).forEach((row) => { row.hidden = !visible; });

    const write = (text, color) => {
        const span = document.createElement('span');
        span.textContent = text;
        if (color) {
            span.style.color = color;
        }
        log.append(span);
        log.scrollTop = log.scrollHeight;
    };

    let ended = false;
    const handle = (event) => {
        switch (event.type) {
            case 'section':
                write(`${log.childNodes.length ? '\n' : ''}${event.text}\n`, '#fff');
                break;
            case 'step':
                write(`  ${event.text} `.padEnd(WIDTH, '.') + (event.text.length + 3 > WIDTH ? '...' : ''));
                break;
            case 'result':
                write(event.ok ? '[OK]\n' : '[FAIL]\n', event.ok ? '#3c3' : '#f44');
                break;
            case 'end':
                ended = true;
                finish(event.ok, event.message ?? '');
                break;
        }
    };

    const finish = (ok, text) => {
        message.textContent = text;
        message.style.color = ok ? '#3c3' : '#f44';
        show(ok ? 'done' : 'failed', true);
    };

    const install = async () => {
        log.replaceChildren();
        message.textContent = '';
        show('form', false);
        show('done', false);
        show('failed', false);
        show('progress', true);
        ended = false;

        const data = new FormData(form);
        data.set('progress', 'stream');
        try {
            const response = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' });
            if (!response.ok || !response.body) {
                throw new Error(`HTTP ${response.status}`);
            }
            const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
            let buffer = '';
            const line = (text) => {
                if (text.trim() === '') {
                    return;
                }
                try {
                    handle(JSON.parse(text));
                } catch {
                    write(`${text}\n`, '#f44');
                }
            };
            for (;;) {
                const { value, done } = await reader.read();
                if (done) {
                    break;
                }
                buffer += value;
                const lines = buffer.split('\n');
                buffer = lines.pop();
                lines.forEach(line);
            }
            line(buffer);
        } catch (error) {
            console.error(error);
        }
        if (!ended) {
            finish(false, log.dataset.unexpected ?? '');
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        install();
    });
    document.getElementById('install-retry')?.addEventListener('click', () => {
        show('progress', false);
        show('failed', false);
        show('form', true);
    });
})();
