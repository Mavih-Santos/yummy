document.querySelector("[data-menu-toggle]")?.addEventListener("click", event => {
  const menu = document.querySelector("[data-menu]");
  const open = menu.classList.toggle("open");
  event.currentTarget.setAttribute("aria-expanded", String(open));
});
