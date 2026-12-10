// El elemento details permite abrir y cerrar el menú con teclado sin depender de JavaScript.
document.querySelectorAll('[data-account-menu]').forEach(function (menu) {
    const trigger = menu.querySelector('summary');
    document.addEventListener('click', function (event) {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            if (trigger) trigger.focus();
        }
    });
    menu.addEventListener('focusout', function (event) {
        if (event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
    });
});
