(() => {
  const { apiRequest, showAlert, money, escapeHtml } = window.Yummy;
  const cartKey = "yummy-cart";
  const cart = JSON.parse(localStorage.getItem(cartKey) || "[]");

  function render() {
    document.querySelectorAll("[data-cart-count]").forEach(el => el.textContent = cart.reduce((sum, item) => sum + item.quantidade, 0));
    document.querySelector("[data-cart-list]").innerHTML = cart.length
      ? cart.map(item => `<div class="cart-line"><span><b>${item.quantidade}x</b> ${escapeHtml(item.nome)}</span><span>${money(item.preco * item.quantidade)}</span></div>`).join("")
      : '<p class="empty-cart">Seu carrinho está vazio. <a class="link" href="cardapio.php">Voltar ao cardápio</a></p>';
    document.querySelector("[data-cart-total]").textContent = money(cart.reduce((sum, item) => sum + item.preco * item.quantidade, 0));
  }

  const date = document.querySelector("[name=data_retirada]");
  date.min = new Date().toLocaleDateString("en-CA");

  document.querySelector("[data-checkout-form]").addEventListener("submit", async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const terms = form.elements.aceite_termos;
    const alert = form.querySelector("[data-alert]");
    document.querySelector("[data-terms-error]").textContent = terms.checked ? "" : "Você precisa aceitar os documentos para continuar.";
    if (!form.reportValidity() || !cart.length) {
      if (!cart.length) showAlert(alert, "Adicione ao menos um item ao carrinho.", "error");
      return;
    }

    const data = Object.fromEntries(new FormData(form));
    const payload = {
      itens: cart.map(({ produto_id, quantidade }) => ({ produto_id, quantidade })),
      data_retirada: data.data_retirada,
      horario_retirada: data.horario_retirada,
      tipo_recebimento: data.tipo_recebimento,
      observacoes: data.observacoes,
      aceite_termos: true
    };

    const button = document.querySelector("[data-checkout-submit]");
    button.disabled = true;
    button.querySelector(".spinner").hidden = false;
    try {
      const result = await apiRequest("pedidos.php", { method: "POST", body: JSON.stringify(payload) });
      localStorage.setItem("yummy-last-order", JSON.stringify({ id: result.data.id, total: result.data.total }));
      localStorage.removeItem(cartKey);
      location.href = "pedido.php?criado=1";
    } catch (error) {
      showAlert(alert, error.message, "error");
      button.disabled = false;
      button.querySelector(".spinner").hidden = true;
    }
  });

  render();
})();
