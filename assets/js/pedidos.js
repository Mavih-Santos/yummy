(() => {
  const { apiRequest, showAlert, money, escapeHtml } = window.Yummy;
  const endpoint = "pedidos.php";
  const alert = document.querySelector("[data-alert]");
  const flow = ["recebido", "aceito", "em_preparo", "pronto", "retirado"];
  const labels = { recebido: "Recebido", aceito: "Aceito", em_preparo: "Em preparo", pronto: "Pronto", retirado: "Retirado" };
  let orders = [];

  function render() {
    const tbody = document.querySelector("[data-orders]");
    tbody.innerHTML = orders.map(order => {
      const index = flow.indexOf(order.status);
      const canBack = index > 0;
      const canAdvance = index >= 0 && index < flow.length - 1;
      const primaryLabel = order.status === "recebido" ? "Aceitar pedido" : "Avançar status";
      return `<tr><td><b>#${order.id}</b></td><td>${escapeHtml(order.cliente)}</td><td>${money(order.valor)}</td><td>Retirada na loja</td><td><span class="badge ${escapeHtml(order.status)}">${escapeHtml(labels[order.status] || order.status)}</span></td><td><div class="order-actions">${canBack ? `<button class="btn btn-secondary btn-small" data-order-back="${order.id}">Voltar status</button>` : ""}${canAdvance ? `<button class="btn btn-primary btn-small" data-order-advance="${order.id}">${primaryLabel}</button>` : '<span class="muted">Concluído</span>'}</div></td></tr>`;
    }).join("");
  }

  async function changeStatus(id, direction) {
    const order = orders.find(item => item.id === id);
    if (!order) return;
    const current = flow.indexOf(order.status);
    const nextIndex = direction === "back" ? current - 1 : current + 1;
    if (nextIndex < 0 || nextIndex >= flow.length) return;
    const nextStatus = flow[nextIndex];
    try {
      const result = await apiRequest(`${endpoint}?id=${id}`, { method: "PATCH", body: JSON.stringify({ status: nextStatus }) });
      order.status = result.data.status;
      render();
      showAlert(alert, `Pedido #${id}: ${labels[order.status]}.`, "success");
    } catch (error) {
      showAlert(alert, error.message, "error");
    }
  }

  document.querySelector("[data-orders]").addEventListener("click", event => {
    const advance = event.target.closest("[data-order-advance]");
    const back = event.target.closest("[data-order-back]");
    if (advance) changeStatus(Number(advance.dataset.orderAdvance), "advance");
    if (back) changeStatus(Number(back.dataset.orderBack), "back");
  });

  apiRequest(endpoint).then(result => {
    orders = result.data || [];
    document.querySelector("[data-orders-loading]").hidden = true;
    if (!orders.length) {
      document.querySelector("[data-orders-loading]").hidden = false;
      document.querySelector("[data-orders-loading]").textContent = "Nenhum pedido encontrado.";
      return;
    }
    document.querySelector("[data-orders-table]").hidden = false;
    render();
  }).catch(error => {
    document.querySelector("[data-orders-loading]").hidden = true;
    showAlert(alert, error.message, "error");
  });
})();
