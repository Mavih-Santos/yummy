<dialog class="modal" id="produto-modal" aria-labelledby="produto-modal-title">
  <form method="dialog" class="modal-card" data-product-form novalidate>

    <div class="modal-header">
      <div>
        <p class="eyebrow">Estoque</p>
        <h2 id="produto-modal-title">Adicionar produto</h2>
      </div>

      <button class="icon-btn" value="cancel" aria-label="Fechar">
        ×
      </button>
    </div>

    <input type="hidden" name="id">

    <div class="form-row">
      <div class="field">
        <label for="produto-nome">Nome</label>

        <input
          id="produto-nome"
          name="nome"
          required
          maxlength="80"
        >

        <small class="field-error"></small>
      </div>

      <div class="field">
        <label for="produto-categoria">Categoria</label>

        <input
          id="produto-categoria"
          name="categoria"
          required
          maxlength="50"
        >

        <small class="field-error"></small>
      </div>
    </div>

    <div class="form-row">
      <div class="field">
        <label for="produto-preco">Preço (R$)</label>

        <input
          id="produto-preco"
          name="preco"
          type="number"
          min="0.01"
          step="0.01"
          required
        >

        <small class="field-error"></small>
      </div>

      <div class="field">
        <label for="produto-estoque">Estoque</label>

        <input
          id="produto-estoque"
          name="estoque"
          type="number"
          min="0"
          step="1"
          required
        >

        <small class="field-error"></small>
      </div>
    </div>

    <div class="field">
      <label for="produto-descricao">Descrição</label>

      <textarea
        id="produto-descricao"
        name="descricao"
        rows="3"
        maxlength="300"
      ></textarea>
    </div>

    <div class="field">
      <label for="produto-imagem">
        Imagem do produto
      </label>

      <div class="image-upload">

        <div class="image-upload-preview" data-image-preview>

          <img
            data-image-preview-img
            alt="Prévia da imagem do produto"
            hidden
          >

          <span
            class="muted"
            data-image-preview-empty
          >
            Sem imagem
          </span>

        </div>

        <div class="image-upload-actions">

          <label
            class="btn btn-secondary btn-small"
            for="produto-imagem"
          >
            Selecionar imagem
          </label>

          <button
            type="button"
            class="btn btn-ghost-danger btn-small"
            data-remove-image
            hidden
          >
            Remover imagem
          </button>

        </div>

      </div>

      <input
        id="produto-imagem"
        name="imagem_arquivo"
        type="file"
        accept="image/png,image/jpeg,image/webp,image/gif"
        hidden
      >

      <input
        type="hidden"
        name="remover_imagem"
        value="0"
      >

      <small>
        PNG, JPG, WEBP ou GIF, até 3&nbsp;MB.
        Deixe em branco para manter a imagem atual.
      </small>

      <small
        class="field-error"
        data-image-error
      ></small>
    </div>

    <div class="field">

      <label for="produto-codigo-barras">
        Código de barras
      </label>

      <div class="input-with-button">

        <input
          id="produto-codigo-barras"
          name="codigo_barras"
          inputmode="numeric"
          autocomplete="off"
          pattern="\d{6,20}"
          maxlength="20"
          placeholder="Ex.: 7891234567895"
        >
        <div>
            <button
              type="button"
              class="btn btn-primary"
              data-generate-barcode
            >
              Gerar código
            </button>
        </div>

      </div>

      <small>
        Opcional. Somente números (6 a 20 dígitos),
        ou clique em “Gerar código”.
      </small>

      <small class="field-error"></small>

    </div>

    <div class="modal-actions">

      <button
        class="btn btn-secondary"
        value="cancel"
      >
        Cancelar
      </button>

      <button
        class="btn btn-primary"
        type="submit"
        data-submit-product
      >
        <span data-button-label>
          Adicionar produto
        </span>

        <span
          class="spinner"
          hidden
        ></span>
      </button>

    </div>

  </form>
</dialog>