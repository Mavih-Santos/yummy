(() => {
  const { apiRequest, apiUrl, showAlert, money, escapeHtml } = window.Yummy;
  const alert = document.querySelector("[data-alert]");
  let period;

  apiRequest("dashboard.php").then(({ data }) => {
    period = data.periodo;
    const summary = data.resumo;
    document.querySelector("[data-periodo]").textContent = `Período: ${new Date(period.inicio + "T12:00:00").toLocaleDateString("pt-BR")} a ${new Date(period.fim + "T12:00:00").toLocaleDateString("pt-BR")}`;
    document.querySelector("[data-total-pedidos]").textContent = summary.total_pedidos;
    document.querySelector("[data-produtos]").textContent = summary.produtos_cadastrados;
    document.querySelector("[data-estoque-baixo]").textContent = summary.produtos_estoque_baixo;
    document.querySelector("[data-mais-vendidos]").innerHTML = data.produtos_mais_vendidos.length
      ? data.produtos_mais_vendidos.map(item => `<div class="list-item"><b>${escapeHtml(item.nome)}</b><span>${item.quantidade} vendidos</span></div>`).join("")
      : '<div class="empty">Sem vendas no período.</div>';
    document.querySelector("[data-pedidos-recentes]").innerHTML = data.pedidos_recentes.length
      ? data.pedidos_recentes.map(item => `<div class="list-item"><span><b>#${item.id}</b> · ${escapeHtml(item.cliente)}</span><span><b>${money(item.valor)}</b> <i class="badge ${escapeHtml(item.status)}">${escapeHtml(item.status.replace("_", " "))}</i></span></div>`).join("")
      : '<div class="empty">Sem pedidos recentes.</div>';
    document.querySelector("[data-dashboard-loading]").hidden = true;
    document.querySelector("[data-dashboard-content]").hidden = false;
  }).catch(error => {
    document.querySelector("[data-dashboard-loading]").hidden = true;
    showAlert(alert, error.message, "error");
  });

  document.querySelector("[data-download-report]").addEventListener("click", () => {
    const query = period ? `?inicio=${encodeURIComponent(period.inicio)}&fim=${encodeURIComponent(period.fim)}` : "";
    location.href = apiUrl(`relatorio.php${query}`);
  });
})();
