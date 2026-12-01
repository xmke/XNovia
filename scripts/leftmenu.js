// Menu links marked with data-popup open in a small window (buddy list, notes).
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-popup]');
    if (!link) {
        return;
    }
    event.preventDefault();
    window.open(link.href, link.dataset.popup, 'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=550,height=280,top=0,left=0')?.focus();
});
