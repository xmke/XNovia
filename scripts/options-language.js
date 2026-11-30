if (window.frameElement) {
    const menu = window.parent.frames.LeftMenu;
    if (menu) {
        menu.location.reload();
    }
}
