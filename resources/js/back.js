(() => {
  document.querySelectorAll('[data-back]').forEach((button) => {
    button.addEventListener('click', () => {
      const referrer = document.referrer;
      const fallback = button.dataset.backFallback;

      if (referrer && new URL(referrer).origin === window.location.origin) {
        window.history.back();
      } else {
        window.location.assign(fallback);
      }
    });
  });
})();
