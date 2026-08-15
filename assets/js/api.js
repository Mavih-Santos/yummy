(function () {
  const scriptUrl = document.currentScript?.src || window.location.href;
  const apiBase = new URL("../../api/", scriptUrl);
  let csrfToken = null;

  function apiUrl(path) {
    if (/^https?:\/\//i.test(path)) return path;
    return new URL(String(path).replace(/^\/+/, ""), apiBase).toString();
  }

  async function getCsrfToken(force = false) {
    if (csrfToken && !force) return csrfToken;
    const response = await fetch(apiUrl("auth.php?action=csrf"), {
      headers: { Accept: "application/json" },
      credentials: "same-origin",
      cache: "no-store"
    });
    const payload = await response.json();
    if (!response.ok || payload.success !== true || !payload.data?.token) {
      throw new Error(payload.message || "Não foi possível iniciar uma sessão segura.");
    }
    csrfToken = payload.data.token;
    return csrfToken;
  }

  async function apiRequest(url, options = {}, retried = false) {
    const method = String(options.method || "GET").toUpperCase();
    const headers = { Accept: "application/json", "X-Requested-With": "XMLHttpRequest", ...(options.headers || {}) };
    if (options.body && !(options.body instanceof FormData)) headers["Content-Type"] = "application/json";
    if (!["GET", "HEAD", "OPTIONS"].includes(method)) headers["X-CSRF-Token"] = await getCsrfToken(retried);

    const response = await fetch(/^https?:\/\//i.test(url) ? url : apiUrl(url), {
      ...options,
      method,
      headers,
      credentials: "same-origin",
      cache: "no-store"
    });

    let payload;
    try {
      payload = await response.json();
    } catch {
      throw new Error("O servidor retornou uma resposta inválida.");
    }

    if (response.status === 419 && !retried) {
      csrfToken = null;
      return apiRequest(url, options, true);
    }
    if (!response.ok || payload.success !== true) {
      throw new Error(payload.message || "Não foi possível concluir a solicitação.");
    }
    return payload;
  }

  function showAlert(element, message, type = "info") {
    if (!element) return;
    element.textContent = message;
    element.className = `alert ${type}`;
    element.hidden = false;
    element.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  const escapeHtml = value => String(value ?? "").replace(/[&<>'"]/g, char => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", "'": "&#39;", '"': "&quot;"
  })[char]);

  window.Yummy = {
    apiRequest,
    apiUrl,
    showAlert,
    escapeHtml,
    money: value => Number(value).toLocaleString("pt-BR", { style: "currency", currency: "BRL" })
  };
})();
