(() => {
  const { apiRequest, showAlert } = window.Yummy;
  const form = document.querySelector("[data-owner-login-form]");
  const alert = document.querySelector("[data-login-alert]");
  if (!form) return;

  form.addEventListener("submit", async event => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const button = form.querySelector("button[type=submit]");
    button.disabled = true;
    try {
      const data = Object.fromEntries(new FormData(form));
      await apiRequest("auth.php?action=login-estabelecimento", {
        method: "POST",
        body: JSON.stringify({ email: data.email, senha: data.senha })
      });
      location.href = "owner/dashboard.php";
    } catch (error) {
      showAlert(alert, error.message, "error");
      button.disabled = false;
    }
  });
})();
