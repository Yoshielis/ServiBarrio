<?php
/** Shared role-aware navigation. Falls back to a minimal public menu. */
$u = Auth::usuario();
if ($u && $u['rol'] === 'admin') {
    require __DIR__ . '/nav_admin.php';
} elseif ($u && $u['rol'] === 'profesional') {
    require __DIR__ . '/nav_profesional.php';
} elseif ($u && $u['rol'] === 'vecino') {
    require __DIR__ . '/nav_vecino.php';
} else { ?>
<header class="cabecera header-publica header-role">
  <a class="marca" href="<?= u('app/paginas/inicio.php') ?>">
    <?php require __DIR__ . '/logo.php'; ?><span>ServiBarrio</span>
  </a>
  <div class="header-acciones">
    <?php require __DIR__ . '/back.php'; ?>
    <details class="nav-menu">
      <summary aria-label="Abrir menú"><span class="menu-icon" aria-hidden="true"></span><span>Menú</span></summary>
      <nav class="nav-publica" aria-label="Navegación pública">
        <a href="<?= u('index.php') ?>">Directorio</a>
        <a href="<?= u('app/auth/login.php') ?>">Iniciar sesión</a>
        <a href="<?= u('app/auth/registro.php') ?>">Crear cuenta</a>
      </nav>
    </details>
  </div>
</header>
<?php } ?>
