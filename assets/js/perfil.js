(() => {
  const { apiRequest, showAlert } = window.Yummy;
  const form = document.querySelector('[data-profile-form]');
  if (!form) return;

  const newPassword = form.elements.nova_senha;
  const confirmPassword = form.elements.confirmar_senha;
  const confirmField = document.querySelector('[data-confirm-password-field]');
  const passwordError = document.querySelector('[data-password-error]');
  const errorAlert = document.querySelector('[data-profile-error]');
  const successAlert = document.querySelector('[data-profile-success]');

  const syncPasswordFields = () => {
    const hasPassword = newPassword.value.length > 0;
    confirmField.hidden = !hasPassword;
    confirmPassword.required = hasPassword;
    if (!hasPassword) {
      confirmPassword.value = '';
      passwordError.textContent = '';
    }
  };

  newPassword.addEventListener('input', syncPasswordFields);
  document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.passwordToggle);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Ocultar' : 'Mostrar';
    });
  });

  apiRequest('perfil.php').then(({ data }) => {
    form.elements.nome.value = data.nome || '';
    form.elements.email.value = data.email || '';
    form.elements.telefone.value = data.telefone || '';
  }).catch(error => showAlert(errorAlert, error.message, 'error'));

  form.addEventListener('submit', async event => {
    event.preventDefault();
    passwordError.textContent = '';
    successAlert.hidden = true;
    errorAlert.hidden = true;
    if (!form.reportValidity()) return;
    if (newPassword.value && newPassword.value !== confirmPassword.value) {
      passwordError.textContent = 'As senhas não coincidem.';
      confirmPassword.focus();
      return;
    }

    const data = Object.fromEntries(new FormData(form));
    try {
      const result = await apiRequest('perfil.php', {
        method: 'PATCH',
        body: JSON.stringify({
          nome: String(data.nome || '').trim(),
          email: String(data.email || '').trim(),
          telefone: String(data.telefone || '').trim(),
          nova_senha: String(data.nova_senha || '')
        })
      });
      showAlert(successAlert, result.message, 'success');
      newPassword.value = '';
      confirmPassword.value = '';
      syncPasswordFields();
    } catch (error) {
      showAlert(errorAlert, error.message, 'error');
    }
  });
})();
