/** @author Edison Wong Ka Wang (25WMR09826) - Shared account dropdown */
(() => {
    const menu = document.getElementById('account-menu');
    if (!menu) return;
    const trigger = menu.querySelector('summary');
    const items = () => [...menu.querySelectorAll('.account-menu-item')];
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
        if (event.key === 'Escape' && menu.open) { event.preventDefault(); close(true); }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            menu.open = true;
            const links = items();
            const current = links.indexOf(document.activeElement);
            const next = current < 0 ? (event.key === 'ArrowDown' ? 0 : links.length - 1)
                : (current + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
            links[next]?.focus();
        }
    });

    const notificationMenu = document.getElementById('notification-menu');
    if (notificationMenu) {
        const notificationTrigger = notificationMenu.querySelector('summary');
        function closeNotificationMenu(restoreFocus = false) {
            notificationMenu.open = false;
            if (restoreFocus) notificationTrigger.focus();
        }
        document.addEventListener('click', event => {
            if (!notificationMenu.contains(event.target)) closeNotificationMenu();
        });
        notificationMenu.addEventListener('focusout', event => {
            if (!notificationMenu.contains(event.relatedTarget)) closeNotificationMenu();
        });
        notificationMenu.addEventListener('keydown', event => {
            if (event.key === 'Escape' && notificationMenu.open) {
                event.preventDefault();
                closeNotificationMenu(true);
            }
        });
    }
})();
