document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.tab');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const title = document.getElementById('form-title');
    const subtitle = document.getElementById('form-subtitle');

    function showForm(name) {
        const showRegister = name === 'register';

        loginForm.hidden = showRegister;
        registerForm.hidden = !showRegister;

        loginForm.classList.toggle('active', !showRegister);
        registerForm.classList.toggle('active', showRegister);

        tabs.forEach(function (tab) {
            const selected = tab.dataset.tab === name;
            tab.classList.toggle('active', selected);
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
        });

        title.textContent = showRegister
            ? 'Únete a EcoReport PA'
            : 'Te damos la bienvenida';

        subtitle.textContent = showRegister
            ? 'Crea tu cuenta y participa en el cuidado ambiental.'
            : 'Ingresa a tu cuenta para continuar.';
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            showForm(tab.dataset.tab);
        });
    });
});