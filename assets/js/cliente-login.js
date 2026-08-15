(() => {
  const { apiRequest, showAlert } = window.Yummy;
  const form = document.querySelector('[data-client-login-form]');
  const alert = document.querySelector('[data-login-info]');
  if (!form) return;

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const button = form.querySelector('button[type=submit]');
    button.disabled = true;
    try {
      const data = Object.fromEntries(new FormData(form));
      await apiRequest('auth.php?action=login-cliente', {
        method: 'POST',
        body: JSON.stringify({ telefone: data.telefone, senha: data.senha })
      });
      location.href = 'cardapio.php';
    } catch (error) {
      showAlert(alert, error.message, 'error');
      button.disabled = false;
    }
  });

  document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.passwordToggle);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Ocultar' : 'Mostrar';
      button.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
    });
  });
})();
