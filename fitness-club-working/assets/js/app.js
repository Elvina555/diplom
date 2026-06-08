document.addEventListener('click', (event) => {
  const btn = event.target.closest('[data-menu-toggle]');
  if (btn) {
    document.querySelector('[data-main-nav]')?.classList.toggle('is-open');
  }
});

document.querySelectorAll('[data-confirm]').forEach((el) => {
  el.addEventListener('click', (event) => {
    const text = el.getAttribute('data-confirm') || 'Подтвердить действие?';
    if (!confirm(text)) event.preventDefault();
  });
});
