// Menu links marked with data-popup open in a small window (buddy list, notes).
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-popup]');
    if (!link) {
        return;
    }
    event.preventDefault();
    window.open(link.href, link.dataset.popup, 'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0')?.focus();
});

const toggle = document.querySelector('.xn-menu-toggle');
if (toggle) {
    toggle.hidden = false;
    const closeMenu = () => toggle.setAttribute('aria-expanded', 'false');
    toggle.addEventListener('click', () => {
        toggle.setAttribute('aria-expanded', toggle.getAttribute('aria-expanded') !== 'true');
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            closeMenu();
            toggle.focus();
        }
    });
    toggle.parentElement.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !toggle.parentElement.contains(event.relatedTarget)) closeMenu();
    });
    document.addEventListener('click', (event) => {
        if (!toggle.parentElement.contains(event.target)) closeMenu();
    });
}
