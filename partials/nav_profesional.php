<?php
$u = Auth::usuario();
<<<<<<< HEAD
<<<<<<< HEAD
$base = Auth::baseUrl();
?>
<header class="cabecera header-profesional header-role" data-role="profesional">
  <a class="marca" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/index.php">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span><small class="role-badge">Profesional</small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav class="nav-publica" aria-label="Funciones de profesional">
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/bandeja_solicitudes.php">Solicitudes</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/mis-servicios.php">Mis servicios</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/perfil_publicar.php">Mi perfil</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/portafolio.php">Portafolio</a>
      <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/ascenso_solicitar.php">Ascenso</a>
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
    <a href="bandeja_solicitudes.php">Solicitudes</a>
    <a href="mis-servicios.php">Mis servicios</a>
    <a href="perfil_publicar.php">Mi perfil</a>
    <a href="portafolio.php">Portafolio</a>
    <a href="ascenso_solicitar.php">Ascenso</a>
    <a href="mi-cuenta.php">Mi cuenta</a>
    <a href="logout.php">Salir</a>
  </nav>
<<<<<<< HEAD
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
</header>
