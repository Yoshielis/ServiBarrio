<?php
$u = Auth::usuario();
?>
<header class="cabecera header-admin header-role" data-role="admin">
  <a class="marca" href="<?= u('app/admin/index.php') ?>">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span><small class="role-badge">Admin</small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav class="nav-publica" aria-label="Funciones de administrador">
      <a href="<?= u('index.php') ?>">Vista pública</a>
      <a href="<?= u('app/admin/index.php') ?>">Panel administrativo</a>
      <a href="<?= u('app/admin/usuarios.php') ?>">Usuarios</a>
      <a href="<?= u('app/admin/categorias.php') ?>">Categorías</a>
      <a href="<?= u('app/admin/ascensos.php') ?>">Ascensos</a>
      <a href="<?= u('app/admin/reclamos.php') ?>">Reclamos</a>
      <a href="<?= u('app/admin/resenas.php') ?>">Reseñas</a>
      <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
      <a class="btn-logout" href="<?= u('app/auth/logout.php') ?>">Cerrar sesión</a>
    </nav>
  </details>
  </div>
</header>
