(() => {
  const { apiRequest, apiUrl, showAlert, money, escapeHtml } = window.Yummy;
  const endpoint = "produtos.php";
  const MAX_IMAGE_BYTES = 3 * 1024 * 1024;
  const ALLOWED_IMAGE_TYPES = ["image/png", "image/jpeg", "image/webp", "image/gif"];
  const grid = document.querySelector("[data-inventory]");
  const loading = document.querySelector("[data-products-loading]");
  const empty = document.querySelector("[data-products-empty]");
  const alert = document.querySelector("[data-alert]");
  const modal = document.querySelector("#produto-modal");
  const confirmModal = document.querySelector("#confirmacao-modal");
  const form = document.querySelector("[data-product-form]");
  const imageInput = form.querySelector("#produto-imagem");
  const imagePreviewImg = form.querySelector("[data-image-preview-img]");
  const imagePreviewEmpty = form.querySelector("[data-image-preview-empty]");
  const imageError = form.querySelector("[data-image-error]");
  const removeImageBtn = form.querySelector("[data-remove-image]");
  const removeImageField = form.elements["remover_imagem"];
  const barcodeInput = form.querySelector("#produto-codigo-barras");
  const generateBarcodeBtn = form.querySelector("[data-generate-barcode]");
  let products = [], deletingId = null;

  function setImagePreview(url) {
    if (url) {
      imagePreviewImg.src = url;
      imagePreviewImg.hidden = false;
      imagePreviewEmpty.hidden = true;
      removeImageBtn.hidden = false;
    } else {
      imagePreviewImg.hidden = true;
      imagePreviewImg.removeAttribute("src");
      imagePreviewEmpty.hidden = false;
      removeImageBtn.hidden = true;
    }
  }

  function render() {
    loading.hidden = true;
    empty.hidden = products.length > 0;
    grid.hidden = products.length === 0;

    grid.innerHTML = products.map(product => `
      <article class="inventory-item">
        <div class="inventory-image">
          ${
            product.imagem
              ? `<img src="../assets/products/${encodeURIComponent(product.imagem)}" alt="${escapeHtml(product.nome)}">`
              : `<span class="muted">Sem imagem</span>`
          }
        </div>

        <div class="inventory-body">
          <div class="inventory-title-row">
            <div>
              <span class="inventory-category">${escapeHtml(product.categoria)}</span>
              <h2>${escapeHtml(product.nome)}</h2>
            </div>

            <span class="stock-chip ${product.estoque <= 5 ? "stock-low" : "stock-ok"}">
              ${product.estoque} un.
            </span>
          </div>

          <p class="inventory-description">
            ${escapeHtml(product.descricao || "Sem descrição cadastrada.")}
          </p>

          <div class="inventory-footer">
            <b class="inventory-price">${money(product.preco)}</b>

            <div class="inline-actions">
              <button class="btn btn-secondary btn-small" data-edit="${product.id}">
                Editar
              </button>

              <button class="btn btn-ghost-danger btn-small" data-delete="${product.id}">
                Excluir
              </button>
            </div>
          </div>
        </div>
      </article>
    `).join("");
  }

  async function load() {
    try {
      const result = await apiRequest(endpoint);

      products = (result.data || []).filter(
        item => item.status !== "inativo" && item.status !== "descontinuado"
      );

      render();
    } catch (error) {
      loading.hidden = true;
      showAlert(alert, error.message, "error");
      empty.hidden = false;
    }
  }

  function openForm(product = null) {
    form.reset();

    form.querySelectorAll(".field-error").forEach(el => {
      el.textContent = "";
    });

    removeImageField.value = "0";

    setImagePreview(
      product && product.imagem
        ? apiUrl(`../assets/products/${encodeURIComponent(product.imagem)}`)
        : null
    );

    document.querySelector("#produto-modal-title").textContent =
      product ? "Editar produto" : "Adicionar produto";

    form.querySelector("[data-button-label]").textContent =
      product ? "Salvar alterações" : "Adicionar produto";

    if (product) {
      Object.entries(product).forEach(([key, value]) => {
        if (form.elements[key] && key !== "imagem") {
          form.elements[key].value = value ?? "";
        }
      });

      barcodeInput.value = product.codigoBarras || "";
    }

    modal.showModal();
  }

  document
    .querySelector("[data-add-product]")
    .addEventListener("click", () => openForm());

  grid.addEventListener("click", event => {
    const edit = event.target.closest("[data-edit]");
    const remove = event.target.closest("[data-delete]");

    if (edit) {
      openForm(
        products.find(item => item.id === Number(edit.dataset.edit))
      );
    }

    if (remove) {
      deletingId = Number(remove.dataset.delete);
      confirmModal.showModal();
    }
  });

  imageInput.addEventListener("change", () => {
    imageError.textContent = "";

    const file = imageInput.files[0];

    if (!file) return;

    if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
      imageError.textContent =
        "Formato inválido. Use PNG, JPG, WEBP ou GIF.";

      imageInput.value = "";
      return;
    }

    if (file.size > MAX_IMAGE_BYTES) {
      imageError.textContent =
        "A imagem deve ter no máximo 3 MB.";

      imageInput.value = "";
      return;
    }

    removeImageField.value = "0";

    const reader = new FileReader();

    reader.onload = () => setImagePreview(reader.result);

    reader.readAsDataURL(file);
  });

  removeImageBtn.addEventListener("click", () => {
    imageInput.value = "";
    removeImageField.value = "1";
    imageError.textContent = "";
    setImagePreview(null);
  });

  function isValidEan13(code) {
    if (!/^\d{13}$/.test(code)) {
      return false;
    }

    let sum = 0;

    for (let index = 0; index < 12; index++) {
      const digit = Number(code[index]);

      sum += index % 2 === 0
        ? digit
        : digit * 3;
    }

    const checkDigit = (10 - (sum % 10)) % 10;

    return checkDigit === Number(code[12]);
  }

  async function generateBarcode() {
    const result = await apiRequest(
      `${endpoint}?action=gerar_codigo`
    );

    const barcode = String(
      result?.data?.codigo_barras ?? ""
    ).trim();

    if (!isValidEan13(barcode)) {
      throw new Error(
        "A API retornou um código de barras inválido."
      );
    }

    barcodeInput.value = barcode;

    barcodeInput.dispatchEvent(
      new Event("input", {
        bubbles: true
      })
    );

    barcodeInput.focus();
    barcodeInput.select();
  }

  generateBarcodeBtn.addEventListener(
    "click",
    async event => {
      /*
       * Este botão fica dentro de um <form method="dialog">.
       * Impedimos explicitamente o comportamento padrão para
       * garantir que gerar o código nunca envie ou feche o formulário.
       */
      event.preventDefault();

      if (generateBarcodeBtn.disabled) {
        return;
      }

      if (
        barcodeInput.value.trim() &&
        !confirm(
          "Este produto já possui um código de barras. Deseja substituí-lo por um novo código gerado automaticamente?"
        )
      ) {
        return;
      }

      generateBarcodeBtn.disabled = true;

      try {
        await generateBarcode();
      } catch (error) {
        showAlert(
          alert,
          error.message,
          "error"
        );
      } finally {
        generateBarcodeBtn.disabled = false;
      }
    }
  );

  form.addEventListener("submit", async event => {
    event.preventDefault();

    if (event.submitter?.value === "cancel") {
      modal.close();
      return;
    }

    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    const id = Number(form.elements.id.value) || null;

    const formData = new FormData(form);

    if (id) {
      formData.set("_method", "PATCH");
    }

    const button = form.querySelector(
      "[data-submit-product]"
    );

    button.disabled = true;

    button.querySelector(".spinner").hidden = false;

    try {
      const result = await apiRequest(
        id
          ? `${endpoint}?id=${id}`
          : endpoint,
        {
          method: "POST",
          body: formData
        }
      );

      if (id) {
        products = products.map(item =>
          item.id === id
            ? result.data
            : item
        );
      } else {
        products.unshift(result.data);
      }

      render();

      modal.close();

      showAlert(
        alert,
        result.message,
        "success"
      );
    } catch (error) {
      showAlert(
        alert,
        error.message,
        "error"
      );
    } finally {
      button.disabled = false;

      button.querySelector(".spinner").hidden = true;
    }
  });

  document
    .querySelector("[data-confirm-form]")
    .addEventListener("submit", async event => {
      event.preventDefault();

      if (event.submitter?.value === "cancel") {
        confirmModal.close();
        return;
      }

      try {
        const result = await apiRequest(
          `${endpoint}?id=${deletingId}`,
          {
            method: "DELETE"
          }
        );

        products = products.filter(
          item => item.id !== deletingId
        );

        render();

        confirmModal.close();

        showAlert(
          alert,
          result.message,
          "success"
        );
      } catch (error) {
        confirmModal.close();

        showAlert(
          alert,
          error.message,
          "error"
        );
      }
    });

  load();
})();