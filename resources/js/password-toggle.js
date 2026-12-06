(() => {
  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = button.closest('.password-field');
    const input = field.querySelector('input');
    const eyeOpen = button.querySelector('[data-eye-open]');
    const eyeHidden = button.querySelector('[data-eye-hidden]');

    button.addEventListener('click', () => {
      const showPassword = input.type === 'password';
      const label = showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña';

      input.type = showPassword ? 'text' : 'password';
      button.setAttribute('aria-label', label);
      button.setAttribute('title', label);
      button.setAttribute('aria-pressed', String(showPassword));
      eyeOpen.hidden = showPassword;
      eyeHidden.hidden = !showPassword;
    });
  });
})();
