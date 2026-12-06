<?php
$sbBase = class_exists('Auth', false) ? Auth::baseUrl() : '';
$sbBackScript = $sbBase !== '' ? $sbBase . '/js/back.js' : 'js/back.js';
?>
<button type="button" class="btn-back" data-back aria-label="Volver a la página anterior" title="Volver; no cierra sesión">
  <span aria-hidden="true">←</span><span>Volver</span>
</button>
<script src="<?= htmlspecialchars($sbBackScript, ENT_QUOTES, 'UTF-8') ?>" defer></script>
