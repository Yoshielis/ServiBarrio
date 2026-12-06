<?php
/** Logo global: solo emite <img>; no crea header ni <a> separado. */
$sbBase = class_exists('Auth', false) ? Auth::baseUrl() : '';
$sbLogo = htmlspecialchars($sbBase . '/img/icons/logo_servibarrio.png', ENT_QUOTES, 'UTF-8');
?>
<img class="sb-brand-logo" src="<?= $sbLogo ?>" alt="" width="44" height="44" loading="eager" decoding="async">
