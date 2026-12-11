/*
 * Event handlers of the game pages without inline JavaScript (Content-Security-Policy).
 *
 *   data-click / data-change / data-keyup / data-keypress / data-focus / data-blur
 *       space separated action names run on that event; data-args: JSON array of arguments
 *   data-tooltip-html (+ data-tooltip-options)
 *       tooltip shown on mouse over (overlib options as words: "STICKY MOUSEOFF DELAY 750")
 *   data-tooltip-content
 *       same, with the markup of the <template> inside the element
 *
 * Only the actions below and the page functions listed in PAGE_FUNCTIONS can be called.
 */
(() => {
    'use strict';

    const POPUP = 'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0';
    const byId = (id) => document.getElementById(String(id));

    // Pages of the game only: an address written into the page (javascript:, data:, another site)
    // cannot take the player elsewhere. Returns the absolute address, or null.
    const gameUrl = (href) => {
        try {
            const url = new URL(href ?? '', window.location.href);
            return url.origin === window.location.origin ? url.href : null;
        } catch {
            return null;
        }
    };
    const refused = (href) => { console.warn('Refused address', href); return null; };

    const ACTIONS = {
        submit(element) { (element.form || element.closest('form'))?.submit(); },
        navigate(element) {
            const href = element.dataset.href ?? element.value;
            const url = gameUrl(href) ?? refused(href);
            if (url !== null) {
                window.location.href = url;
            }
        },
        back() { window.history.back(); },
        confirm(element, event) {
            if (!window.confirm(element.dataset.confirm ?? '')) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        },
        popup(element, event) {
            event.preventDefault();
            const href = element.dataset.href ?? element.getAttribute('href');
            const url = href ? (gameUrl(href) ?? refused(href)) : null;
            if (url !== null) {
                window.open(url, '', POPUP)?.focus();
            }
        },
        // Ship and resource fields showing 0 when empty.
        'clear-zero'(element) { if (element.value === '0') { element.value = ''; } },
        'restore-zero'(element) { if (element.value === '') { element.value = '0'; } },
        'set-value'(element, event, id, value) { const target = byId(id); if (target) { target.value = value; } },
        'copy-checked'(element, event, id) { const target = byId(id); if (target) { target.checked = element.checked; } },
        'copy-selection'(element, event, id) { const target = byId(id); if (target) { target.selectedIndex = element.selectedIndex; } },
        'no-angle-brackets'(element, event) { if (event.key === '<' || event.key === '>') { event.preventDefault(); } },
    };

    // Functions defined by the page scripts (fleets.js, galaxy.js, cntchar.js, merchant pages...).
    const PAGE_FUNCTIONS = new Set([
        'shortInfo', 'calcul', 'calculateTransportCapacity', 'galaxy_submit', 'doit', 'setTarget', 'maxShip',
        'maxShips', 'noShips', 'maxResource', 'maxResources', 'cntchar',
    ]);

    const run = (element, names, event) => {
        let args = [];
        if (element.dataset.args) {
            try {
                args = JSON.parse(element.dataset.args);
            } catch {
                args = [];
            }
        }
        if (element.tagName === 'A' && event.type === 'click' && (element.getAttribute('href') ?? '#') === '#') {
            event.preventDefault();
        }
        for (const name of names.trim().split(/\s+/)) {
            if (Object.hasOwn(ACTIONS, name)) {
                ACTIONS[name](element, event, ...args);
            } else if (PAGE_FUNCTIONS.has(name) && typeof window[name] === 'function') {
                window[name].apply(element, args);
            } else {
                console.warn('Unknown action', name);
            }
        }
    };

    const EVENTS = { click: 'click', change: 'change', keyup: 'keyup', keypress: 'keypress', focusin: 'focus', focusout: 'blur' };
    for (const [type, key] of Object.entries(EVENTS)) {
        const attribute = 'data-' + key;
        document.addEventListener(type, (event) => {
            const element = event.target instanceof Element ? event.target.closest('[' + attribute + ']') : null;
            if (element !== null) {
                run(element, element.getAttribute(attribute), event);
            }
        });
    }

    // Tooltips (scripts/tooltip.js provides overlib and nd).
    const COMMAND = /^[A-Z]+$/;
    const options = (text) => (text ?? 'STICKY MOUSEOFF DELAY 750 CENTER OFFSETX -40 OFFSETY -40')
        .split(/[\s,]+/).filter((word) => word !== '')
        .map((word) => COMMAND.test(word) ? Symbol.for('tooltip.' + word) : (Number.isNaN(Number(word)) ? word : Number(word)));
    const tooltipOf = (target) => target instanceof Element ? target.closest('[data-tooltip-html], [data-tooltip-content]') : null;

    document.addEventListener('mouseover', (event) => {
        const element = tooltipOf(event.target);
        if (element === null || element.contains(event.relatedTarget) || typeof window.overlib !== 'function') {
            return;
        }
        const html = element.hasAttribute('data-tooltip-html')
            ? element.dataset.tooltipHtml
            : (element.querySelector(':scope > template')?.innerHTML ?? '');
        window.overlib(html, ...options(element.dataset.tooltipOptions));
    });
    document.addEventListener('mouseout', (event) => {
        const element = tooltipOf(event.target);
        if (element !== null && !element.contains(event.relatedTarget) && typeof window.nd === 'function') {
            window.nd();
        }
    });
})();
