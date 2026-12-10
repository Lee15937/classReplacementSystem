(() => {
    const menu = document.getElementById('notification-menu');
    if (!menu) return;

    const trigger = menu.querySelector('summary');
    function close(restoreFocus = false) {
        menu.open = false;
        if (restoreFocus) trigger.focus();
    }

    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) close();
    });
    menu.addEventListener('focusout', event => {
        if (!menu.contains(event.relatedTarget)) close();
    });
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            event.preventDefault();
            close(true);
        }
    });
})();
