(() => {
  const { apiRequest, showAlert } = window.Yummy;
  const form = document.querySelector('[data-client-register-form]');
  const alert = document.querySelector('[data-register-alert]');
  if (!form) return;

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const data = Object.fromEntries(new FormData(form));
    if (data.senha !== data.confirmar_senha) {
      showAlert(alert, 'As senhas não coincidem.', 'error');
      return;
    }
    const button = form.querySelector('button[type=submit]');
    button.disabled = true;
    try {
      await apiRequest('auth.php?action=cadastro-cliente', {
        method: 'POST',
        body: JSON.stringify({ nome: data.nome, email: data.email, telefone: data.telefone, senha: data.senha })
      });
      location.href = 'cardapio.php';
    } catch (error) {
      showAlert(alert, error.message, 'error');
      button.disabled = false;
    }
  });
})();
