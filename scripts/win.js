/* Small window used by the buddy list and the phalanx. */
window.fenster = (url, name) => {
    window.open(url, name, 'resizable=yes,scrollbars=yes,menubar=no,toolbar=no,width=640,height=480,top=0,left=0')?.focus();
};
