document.addEventListener('click', function (event) {
  if (!event.target.closest('[data-back]')) return;
  if (window.history.length > 1) window.history.back();
  else window.location.href = 'index.php';
});
