<?php
$u = Auth::usuario();
<<<<<<< HEAD
<<<<<<< HEAD
$base = Auth::baseUrl();
?>
<header class="cabecera header-vecino header-role" data-role="vecino">
  <a class="marca" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/index.php">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span><small class="role-badge">Vecino</small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav class="nav-publica" aria-label="Funciones de vecino">
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/index.php">Buscar</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/mis-solicitudes.php">Mis solicitudes</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/mis-reclamos.php">Mis reclamos</a>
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
  <a class="marca" href="index.php">ServiBarrio</a>
  <nav class="nav-publica">
    <a href="index.php">Buscar</a>
    <a href="mis-solicitudes.php">Mis solicitudes</a>
    <a href="mi-cuenta.php">Mi cuenta</a>
    <a href="logout.php">Salir</a>
  </nav>
<<<<<<< HEAD
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
</header>
