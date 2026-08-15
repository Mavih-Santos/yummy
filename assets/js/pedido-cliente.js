(() => {
  const { apiRequest, money, escapeHtml, showAlert } = window.Yummy;
  const target = document.querySelector("[data-last-order]");
  const labels = {
    recebido: { title: "Pedido recebido", text: "Seu pedido chegou ao estabelecimento e aguarda aceite." },
    aceito: { title: "Pedido aceito", text: "O estabelecimento aceitou seu pedido." },
    em_preparo: { title: "Em preparo", text: "Seu pedido está sendo preparado." },
    pronto: { title: "Pronto para retirada", text: "Seu pedido está pronto para retirada na loja." },
    retirado: { title: "Pedido retirado", text: "Pedido concluído. Obrigado por comprar com a Yummy!" },
    cancelado: { title: "Pedido cancelado", text: "Este pedido foi cancelado." }
  };

  async function resolveLastOrderId() {
    const local = JSON.parse(localStorage.getItem("yummy-last-order") || "null");
    if (local?.id) return Number(local.id);
    const result = await apiRequest("pedidos.php");
    const latest = result.data?.[0];
    if (!latest?.id) return null;
    localStorage.setItem("yummy-last-order", JSON.stringify({ id: latest.id, total: latest.valor }));
    return Number(latest.id);
  }

  async function render() {
    try {
      const orderId = await resolveLastOrderId();
      if (!orderId) {
        target.innerHTML = '<p class="muted">Você ainda não possui pedidos.</p><a class="btn btn-primary" href="cardapio.php">Ver cardápio</a>';
        return;
      }
      const result = await apiRequest(`pedidos.php?id=${encodeURIComponent(orderId)}`);
      const order = result.data;
      const copy = labels[order.status] || { title: "Acompanhando pedido", text: "O status do seu pedido foi atualizado." };
      target.innerHTML = `<p class="eyebrow">Pedido #${order.id}</p><h2>${escapeHtml(copy.title)}</h2><p>${escapeHtml(copy.text)}</p><div class="status-step"><span class="badge ${escapeHtml(order.status)}">${escapeHtml(order.status.replace("_", " "))}</span><p><b>Total:</b> ${money(order.valor)}</p><p class="muted">Retirada na loja${order.data_retirada ? ` · ${escapeHtml(order.data_retirada)}` : ""}${order.horario_retirada ? ` às ${escapeHtml(order.horario_retirada)}` : ""}</p></div><a class="btn btn-primary" href="cardapio.php">Voltar ao cardápio</a>`;
    } catch (error) {
      showAlert(target, error.message, "error");
    }
  }

  render();
  setInterval(render, 30000);
})();
