<?php
$u = Auth::usuario();
if ($u && $u['rol'] === 'admin') {
    require __DIR__ . '/nav_admin.php';
    return;
}
if ($u && $u['rol'] === 'profesional') {
    require __DIR__ . '/nav_profesional.php';
    return;
}
if ($u) {
    require __DIR__ . '/nav_vecino.php';
    return;
}
?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="cabecera">
  <a class="marca" href="index.php">ServiBarrio</a>
  <nav class="nav-publica" aria-label="Principal">
    <a href="index.php">Buscar</a>
    <a href="login.php">Iniciar sesión</a>
    <a class="btn pequeno" href="registro.php">Crear cuenta</a>
  </nav>
</header>
