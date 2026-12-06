<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$error = '';
$volver = $_GET['volver'] ?? $_POST['volver'] ?? u('index.php');
$volver = str_replace(["\r", "\n", "\0"], '', (string) $volver);
if ($volver === ''
    || str_starts_with($volver, '\\')
    || str_contains($volver, '\\')
    || str_contains($volver, '//')
    || preg_match('#^[a-z][a-z0-9+.-]*:#i', $volver)) {
    $volver = u('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $st = Database::get()->prepare('SELECT * FROM usuarios WHERE email = ? AND activo = 1');
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || !password_verify($pass, $u['password_hash'])) {
        $error = 'Correo o contraseña incorrectos.';
    } elseif (!$u['email_confirmado']) {
        $error = 'Debes confirmar tu correo antes de entrar.';
    } else {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => (int) $u['id'], 'nombre' => $u['nombre'],
            'email' => $u['email'], 'rol' => $u['rol'],
        ];
        unset($_SESSION['_sb_verificado']);
        Contacto::auditar((int) $u['id'], 'inicio_sesion');
        header('Location: ' . ($volver !== '' ? $volver : u('index.php')));
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
</head>
<body class="auth login-page">
<header class="login-header">
  <a class="auth-brand sb-brand" href="<?= u('app/paginas/inicio.php') ?>">
    <img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44">
    <span>ServiBarrio</span>
  </a>
  <div class="login-header-actions">
    <span>¿Eres nuevo?</span>
    <a class="login-register-link" href="<?= u('app/auth/registro.php') ?>">Crear cuenta</a>
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
  </div>
</header>

<main class="login-layout" aria-labelledby="login-title">
  <section class="login-info-grid">
    <p class="eyebrow">Servicios cerca de ti</p>
    <h1 id="login-title">Inicia sesión en ServiBarrio</h1>
    <p class="login-lead">Encuentra profesionales de tu comunidad, coordina tus solicitudes y mantén todo en un mismo lugar.</p>

    <?php if ($error): ?><p class="error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" class="login-form">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="volver" value="<?= htmlspecialchars($volver) ?>">
      <label>Correo
        <input type="email" name="email" autocomplete="email" required>
      </label>
      <label for="login-password">Contraseña</label>
      <div class="password-field">
        <input id="login-password" type="password" name="password" autocomplete="current-password" required>
        <button type="button" class="password-toggle" data-password-toggle aria-controls="login-password"
                aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
          <svg class="password-toggle-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <g data-eye-open>
              <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12Z"/>
              <circle cx="12" cy="12" r="3"/>
            </g>
            <g data-eye-hidden hidden>
              <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12Z"/>
              <circle cx="12" cy="12" r="3"/>
              <path d="m3 3 18 18"/>
            </g>
          </svg>
        </button>
      </div>
      <button class="btn login-submit">Entrar</button>
    </form>
    <p class="login-signup">¿No tienes cuenta? <a href="<?= u('app/auth/registro.php') ?>">Regístrate</a></p>
    <p class="demo">Cuentas demo: vecina@demo.pa · tecnico@demo.pa · admin@demo.pa (Demo1234)</p>
  </section>

  <aside class="login-image-grid" aria-label="Presentación de ServiBarrio">
    <div class="login-artwork" role="img" aria-label="Ilustración de la comunidad ServiBarrio, sus profesionales y servicios">
      <span class="login-art-orbit login-art-orbit-one"></span>
      <span class="login-art-orbit login-art-orbit-two"></span>
      <div class="login-art-logo">
        <img src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="">
      </div>
      <div class="login-art-card login-art-card-top">
        <img src="<?= u('resources/img/icons/sb-community.svg') ?>" alt="">
        <span>Tu comunidad</span>
      </div>
      <div class="login-art-card login-art-card-left">
        <img src="<?= u('resources/img/icons/sb-tools.svg') ?>" alt="">
        <span>Profesionales locales</span>
      </div>
      <div class="login-art-card login-art-card-right">
        <img src="<?= u('resources/img/icons/sb-shield.svg') ?>" alt="">
        <span>Perfiles verificados</span>
      </div>
      <p class="login-art-caption">Conecta con los servicios de tu barrio.</p>
    </div>
  </aside>
</main>
<script src="<?= u('resources/js/password-toggle.js') ?>" defer></script>
</body>
</html>
