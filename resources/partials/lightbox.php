<dialog id="sb-lightbox" class="sb-lightbox" aria-label="Imagen ampliada">
  <button type="button" class="lightbox-close" data-lightbox-close aria-label="Cerrar imagen">×</button>
  <img id="sb-lightbox-img" alt="">
  <p id="sb-lightbox-caption"></p>
</dialog>
<script>
(function () {
  const dialog = document.getElementById('sb-lightbox');
  const image = document.getElementById('sb-lightbox-img');
  const caption = document.getElementById('sb-lightbox-caption');
  if (!dialog || !image) return;

  document.addEventListener('click', function (event) {
    const link = event.target.closest('[data-lightbox]');
    if (link) {
      event.preventDefault();
      image.src = link.href;
      image.alt = link.querySelector('img')?.alt || link.dataset.caption || '';
      caption.textContent = link.dataset.caption || '';
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', '');
    }
    if (event.target.closest('[data-lightbox-close]')) dialog.close();
  });

  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) dialog.close();
  });
})();
</script>
<style>
.sb-lightbox { border:1px solid #000; border-radius:16px; background:#fff; color:#000; max-width:min(96vw,1400px); max-height:94vh; padding:1rem; }
.sb-lightbox::backdrop { background:rgba(0,0,0,.72); }
.sb-lightbox img { max-width:100%; max-height:82vh; object-fit:contain; margin:auto; }
.sb-lightbox p { color:#000; text-align:center; }
.lightbox-close { border:1px solid #000; background:#fff; color:#000; border-radius:999px; width:42px; height:42px; cursor:pointer; float:right; font-size:1.4rem; }
</style>
