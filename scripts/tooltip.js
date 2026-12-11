/*
 * Tooltips of the game pages.
 *
 * Replaces overLIB 4.21 and wz_tooltip 3.31 while keeping the calls found in the
 * pages: onmouseover="return overlib(html, STICKY, MOUSEOFF, DELAY, 750, CENTER,
 * OFFSETX, -40, OFFSETY, -40)" and onmouseout="return nd();". Elements with a
 * data-tooltip attribute show its text without any handler.
 */
(() => {
    'use strict';

    // overLIB command names used as arguments; the ones listed in VALUED take a value.
    const COMMANDS = ['STICKY', 'MOUSEOFF', 'DELAY', 'CENTER', 'LEFT', 'RIGHT', 'ABOVE', 'BELOW', 'OFFSETX', 'OFFSETY', 'WIDTH', 'CAPTION', 'TIMEOUT', 'NOCLOSE', 'HAUTO', 'VAUTO'];
    const VALUED = new Set(['DELAY', 'OFFSETX', 'OFFSETY', 'WIDTH', 'CAPTION', 'TIMEOUT']);
    for (const name of COMMANDS) {
        window[name] = Symbol.for('tooltip.' + name);
    }

    const pointer = { x: 0, y: 0 };
    let box = null;
    let current = null;
    let showTimer = 0;
    let hideTimer = 0;

    const element = () => {
        if (box === null) {
            box = document.createElement('div');
            box.id = 'overDiv';
            box.className = 'xn-tooltip';
            box.hidden = true;
            // Same box as the former overLIB defaults; set here so that no stylesheet is required.
            Object.assign(box.style, {
                position: 'absolute',
                zIndex: '1000',
                padding: '1px',
                background: '#202427',
                color: '#fff',
                font: '10px Verdana, Arial, Helvetica, sans-serif',
            });
            box.addEventListener('mouseleave', () => {
                if (current?.mouseoff) {
                    hide();
                }
            });
            document.body.append(box);
        }
        return box;
    };

    const parse = (args) => {
        const options = { sticky: false, mouseoff: false, delay: 0, center: false, left: false, offsetX: 10, offsetY: 10, width: 0, caption: '', timeout: 0 };
        for (let i = 0; i < args.length; i++) {
            const name = typeof args[i] === 'symbol' ? Symbol.keyFor(args[i])?.replace('tooltip.', '') : null;
            const value = name !== null && VALUED.has(name) ? args[++i] : undefined;
            switch (name) {
                case 'STICKY': options.sticky = true; break;
                case 'MOUSEOFF': options.mouseoff = true; break;
                case 'DELAY': options.delay = Number(value) || 0; break;
                case 'CENTER': options.center = true; break;
                case 'LEFT': options.left = true; break;
                case 'OFFSETX': options.offsetX = Number(value) || 0; break;
                case 'OFFSETY': options.offsetY = Number(value) || 0; break;
                case 'WIDTH': options.width = Number(value) || 0; break;
                case 'CAPTION': options.caption = String(value ?? ''); break;
                case 'TIMEOUT': options.timeout = Number(value) || 0; break;
                default: break;
            }
        }
        return options;
    };

    const place = () => {
        const target = element();
        const width = target.offsetWidth;
        const height = target.offsetHeight;
        let x = pointer.x + current.offsetX;
        if (current.center) {
            x = pointer.x - width / 2 + current.offsetX;
        } else if (current.left) {
            x = pointer.x - width - current.offsetX;
        }
        let y = pointer.y + current.offsetY;
        // keep the tooltip inside the visible part of the page
        const right = window.scrollX + document.documentElement.clientWidth;
        const bottom = window.scrollY + document.documentElement.clientHeight;
        x = Math.max(window.scrollX, Math.min(x, right - width));
        if (y + height > bottom) {
            y = Math.max(window.scrollY, pointer.y - height - Math.abs(current.offsetY));
        }
        target.style.left = `${Math.round(x)}px`;
        target.style.top = `${Math.round(y)}px`;
    };

    const show = (html, options) => {
        clearTimeout(hideTimer);
        current = options;
        const target = element();
        target.style.width = options.width > 0 ? `${options.width}px` : '';
        // The HTML comes from the page; the caption is text.
        target.innerHTML = html;
        if (options.caption !== '') {
            const caption = document.createElement('div');
            caption.className = 'xn-tooltip-caption';
            caption.textContent = options.caption;
            target.prepend(caption);
        }
        target.hidden = false;
        place();
        if (options.timeout > 0) {
            hideTimer = setTimeout(hide, options.timeout);
        }
    };

    const hide = () => {
        clearTimeout(showTimer);
        clearTimeout(hideTimer);
        current = null;
        if (box !== null) {
            box.hidden = true;
            box.innerHTML = '';
        }
    };

    window.overlib = (html, ...args) => {
        const options = parse(args);
        clearTimeout(showTimer);
        if (options.delay > 0) {
            showTimer = setTimeout(() => show(String(html), options), options.delay);
        } else {
            show(String(html), options);
        }
        return true;
    };

    // Leaving the link: a sticky tooltip that is already shown stays until the pointer leaves it.
    window.nd = () => {
        clearTimeout(showTimer);
        if (current?.sticky && box !== null && !box.hidden) {
            return true;
        }
        hide();
        return true;
    };

    // place() reads the size of the box (a layout): at most once per frame, not once per event.
    const following = () => current !== null && !current.sticky && box !== null && !box.hidden;
    let frame = 0;
    document.addEventListener('mousemove', (event) => {
        pointer.x = event.pageX;
        pointer.y = event.pageY;
        if (frame === 0 && following()) {
            frame = requestAnimationFrame(() => {
                frame = 0;
                if (following()) {
                    place();
                }
            });
        }
    }, { passive: true });

    // Plain-text tooltips: <a data-tooltip="...">
    document.addEventListener('mouseover', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-tooltip]') : null;
        if (target === null) {
            return;
        }
        pointer.x = event.pageX;
        pointer.y = event.pageY;
        const text = document.createElement('span');
        text.textContent = target.dataset.tooltip;
        show(text.outerHTML, parse([]));
        target.addEventListener('mouseleave', hide, { once: true });
    });

    // A click elsewhere closes a sticky tooltip.
    document.addEventListener('click', (event) => {
        if (current?.sticky && box !== null && !box.contains(event.target)) {
            hide();
        }
    });
})();
