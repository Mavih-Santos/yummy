(() => {
  const { apiRequest, showAlert, money, escapeHtml } = window.Yummy;
  const cartKey = "yummy-cart";
  let products = [];

  const getCart = () => JSON.parse(localStorage.getItem(cartKey) || "[]");
  const setCart = cart => { localStorage.setItem(cartKey, JSON.stringify(cart)); renderCart(); };

  function renderCart() {
    const cart = getCart();
    const count = cart.reduce((sum, item) => sum + item.quantidade, 0);
    document.querySelectorAll("[data-cart-count]").forEach(el => el.textContent = count);
    const list = document.querySelector("[data-cart-list]");
    if (!list) return;
    list.innerHTML = cart.length ? cart.map(item => `<div class="cart-line"><span><b>${item.quantidade}x</b> ${escapeHtml(item.nome)}</span><span>${money(item.preco * item.quantidade)} <button class="text-btn" data-remove="${item.produto_id}" aria-label="Remover">×</button></span></div>`).join("") : '<p class="empty-cart">Seu carrinho está vazio.</p>';
    document.querySelectorAll("[data-cart-total]").forEach(el => el.textContent = money(cart.reduce((sum, item) => sum + item.preco * item.quantidade, 0)));
  }

  document.addEventListener("click", event => {
    const add = event.target.closest("[data-add]");
    const remove = event.target.closest("[data-remove]");
    if (add) {
      const product = products.find(item => item.id === Number(add.dataset.add));
      if (!product || product.estoque < 1) return;
      const cart = getCart();
      const current = cart.find(item => item.produto_id === product.id);
      if (current) {
        if (current.quantidade >= product.estoque) {
          showAlert(document.querySelector("[data-alert]"), "Você atingiu o estoque disponível deste produto.", "error");
          return;
        }
        current.quantidade++;
      } else {
        cart.push({ produto_id: product.id, nome: product.nome, preco: product.preco, quantidade: 1 });
      }
      setCart(cart);
      showAlert(document.querySelector("[data-alert]"), `${product.nome} adicionado ao carrinho.`, "success");
    }
    if (remove) setCart(getCart().filter(item => item.produto_id !== Number(remove.dataset.remove)));
  });

  Promise.all([
    apiRequest("produtos.php"),
    apiRequest("perfil.php")
  ]).then(([productResult, profileResult]) => {
    products = (productResult.data || []).filter(item => item.ativo);
    const label = document.querySelector("[data-profile-cta-label]");
    if (label && profileResult.data?.nome) label.textContent = `Olá, ${profileResult.data.nome}`;

    const target = document.querySelector("[data-products]");
    document.querySelector("[data-menu-loading]").hidden = true;
    if (!products.length) {
      document.querySelector("[data-menu-empty]").hidden = false;
      return;
    }
    target.hidden = false;
    target.innerHTML = products.map(product => {
      const image = product.imagem ? `<img src="../assets/products/${encodeURIComponent(product.imagem)}" alt="${escapeHtml(product.nome)}">` : '<div class="inventory-image"><span class="muted">Sem imagem</span></div>';
      return `<article class="product-card">${image}<div class="product-card-content"><span>${escapeHtml(product.categoria)}</span><h2>${escapeHtml(product.nome)}</h2><p>${escapeHtml(product.descricao || "Produto Yummy.")}</p><div class="product-card-footer"><b>${money(product.preco)}</b><button class="btn btn-primary btn-small" data-add="${product.id}" ${product.estoque < 1 ? "disabled" : ""}>${product.estoque < 1 ? "Esgotado" : "Adicionar"}</button></div></div></article>`;
    }).join("");
  }).catch(error => {
    document.querySelector("[data-menu-loading]").hidden = true;
    showAlert(document.querySelector("[data-alert]"), error.message, "error");
  });

  renderCart();
})();
