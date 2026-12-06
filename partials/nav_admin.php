<?php
$u = Auth::usuario();
<<<<<<< HEAD
<<<<<<< HEAD
$base = Auth::baseUrl();
?>
<header class="cabecera header-admin header-role" data-role="admin">
  <a class="marca" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/index.php">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span><small class="role-badge">Admin</small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav class="nav-publica" aria-label="Funciones de administrador">
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/usuarios.php">Usuarios</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/categorias.php">Categorías</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/ascensos.php">Ascensos</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/reclamos.php">Reclamos</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/resenas.php">Reseñas</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/mi-cuenta.php">Mi cuenta</a>
      <a class="btn-logout" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/logout.php">Cerrar sesión</a>
    </nav>
  </details>
  </div>
=======
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
?>
<header class="cabecera">
  <a class="marca" href="index.php">ServiBarrio · Admin</a>
  <nav class="nav-publica">
    <a href="usuarios.php">Usuarios</a>
    <a href="ascensos.php">Ascensos</a>
    <a href="reclamos.php">Reclamos</a>
    <a href="categorias.php">Categorías</a>
    <a href="../mi-cuenta.php">Mi cuenta</a>
    <a href="logout.php">Salir</a>
  </nav>
<<<<<<< HEAD
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
</header>
