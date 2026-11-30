(() => {
    const toggle = document.querySelector('[data-login-password-toggle]');
    if (!toggle) return;

    const password = document.getElementById(toggle.getAttribute('aria-controls'));
    const icon = toggle.querySelector('use');
    if (!password || !icon) return;

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const showPassword = password.type === 'password';
        password.type = showPassword ? 'text' : 'password';
        toggle.setAttribute('aria-label', showPassword ? 'Ocultar senha' : 'Mostrar senha');
        icon.setAttribute('href', showPassword ? '#login-eye-closed' : '#login-eye');
    });
})();
