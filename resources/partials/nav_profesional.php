<?php
$u = Auth::usuario();
$stPerfil = Database::get()->prepare(
    "SELECT id FROM profesionales WHERE usuario_id = ? AND estado = 'publicado' LIMIT 1"
);
$stPerfil->execute([(int) $u['id']]);
$miInicioId = (int) $stPerfil->fetchColumn();
?>
<header class="cabecera header-profesional header-role" data-role="profesional">
  <a class="marca" href="<?= u('app/paginas/inicio.php') ?>">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span><small class="role-badge">Profesional</small>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
  <details class="nav-menu">
    <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
    <nav class="nav-publica" aria-label="Funciones de profesional">
      <a href="<?= u('index.php') ?>">Buscar</a>
      <?php if ($miInicioId > 0): ?>
        <a href="<?= u('app/perfiles/perfil_publico.php') ?>?id=<?= $miInicioId ?>">Mi Inicio</a>
      <?php endif; ?>
      <a href="<?= u('app/solicitudes/bandeja_solicitudes.php') ?>">Solicitudes</a>
      <a href="<?= u('app/perfiles/mis-servicios.php') ?>">Mis servicios</a>
      <a href="<?= u('app/perfiles/perfil_publicar.php') ?>">Mi perfil</a>
      <a href="<?= u('app/perfiles/portafolio.php') ?>">Portafolio</a>
      <a href="<?= u('app/solicitudes/ascenso_solicitar.php') ?>">Ascenso</a>
      <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
      <a class="btn-logout" href="<?= u('app/auth/logout.php') ?>">Cerrar sesión</a>
    </nav>
  </details>
  </div>
</header>
