<?php
$u = Auth::usuario();
?>
<header class="cabecera header-vecino header-role" data-role="vecino">
  <a class="marca" href="<?= u('app/paginas/inicio.php') ?>">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span><small class="role-badge">Vecino</small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav class="nav-publica" aria-label="Funciones de vecino">
      <a href="<?= u('index.php') ?>">Buscar</a>
      <a href="<?= u('app/solicitudes/mis-solicitudes.php') ?>">Mis solicitudes</a>
      <a href="<?= u('app/reclamos/mis-reclamos.php') ?>">Mis reclamos</a>
      <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
      <a class="btn-logout" href="<?= u('app/auth/logout.php') ?>">Cerrar sesión</a>
    </nav>
  </details>
  </div>
</header>
