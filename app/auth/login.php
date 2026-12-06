<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$cfg = require __DIR__ . '/../../config/config.php';
$maxIntentos = (int) ($cfg['app']['login_max_intentos'] ?? 5);
$ventanaMin  = (int) ($cfg['app']['login_ventana_min'] ?? 15);

$error = '';
$email = '';
$volver = $_GET['volver'] ?? $_POST['volver'] ?? u('index.php');
$volver = str_replace(["\r", "\n", "\0"], '', (string) $volver);
if ($volver === ''
    || str_starts_with($volver, '\\')
    || str_contains($volver, '\\')
    || str_contains($volver, '//')
    || preg_match('#^[a-z][a-z0-9+.-]*:#i', $volver)) {
    $volver = u('index.php');
}

function registrarIntento(string $email, bool $exito): void
{
    try {
        Database::get()->prepare('INSERT INTO intentos_login (email, ip, exito) VALUES (?,?,?)')
            ->execute([$email, $_SERVER['REMOTE_ADDR'] ?? null, $exito ? 1 : 0]);
    } catch (Throwable $e) {
    }
}

function intentosFallidos(string $email, int $ventana): int
{
    try {
        $st = Database::get()->prepare(
            'SELECT COUNT(*) FROM intentos_login
              WHERE email = ? AND exito = 0 AND creado_en > DATE_SUB(NOW(), INTERVAL ' . $ventana . ' MINUTE)'
        );
        $st->execute([$email]);
        return (int) $st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = (string) ($_POST['password'] ?? '');

    $v = (new Validador())->requerido('email', $email)->maximo('email', $email, 150);
    if ($v->ok()) {
        $v->email('email', $email);
    }

    if (!$v->ok()) {
        $error = 'Escribe un correo electrónico válido.';
    } elseif (intentosFallidos($email, $ventanaMin) >= $maxIntentos) {
        $error = 'Demasiados intentos fallidos. Espera ' . $ventanaMin . ' minutos e inténtalo de nuevo.';
    } elseif ($pass === '' || strlen($pass) > 72) {
        $error = 'Correo o contraseña incorrectos.';
        registrarIntento($email, false);
    } else {
        $st = Database::get()->prepare('SELECT * FROM usuarios WHERE LOWER(email) = ? AND activo = 1');
        $st->execute([$email]);
        $u = $st->fetch();

        if (!$u || !password_verify($pass, $u['password_hash'])) {
            registrarIntento($email, false);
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
            registrarIntento($email, true);
            try {
                Database::get()->prepare('DELETE FROM intentos_login WHERE email = ? AND exito = 0')->execute([$email]);
            } catch (Throwable $e) {
            }
            header('Location: ' . ($volver !== '' ? $volver : u('index.php')));
            exit;
        }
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
</head>
<body class="auth">
<div class="auth-topbar"><?php require __DIR__ . '/../../resources/partials/back.php'; ?></div>
<a class="auth-brand sb-brand" href="<?= u('app/paginas/inicio.php') ?>"><img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44"><span>ServiBarrio</span></a>


<main class="caja-auth">
  <h1>Iniciar sesión</h1>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="volver" value="<?= e($volver) ?>">
    <label>Correo <input type="email" name="email" maxlength="150" autocomplete="username" value="<?= e($email) ?>" required></label>
    <label>Contraseña <input type="password" name="password" maxlength="72" autocomplete="current-password" required></label>
    <button class="btn">Entrar</button>
  </form>
  <p>¿No tienes cuenta? <a href="<?= u('app/auth/registro.php') ?>">Regístrate</a></p>
  <p class="demo">Cuentas demo: vecina@demo.pa · tecnico@demo.pa · admin@demo.pa (Demo1234)</p>
</main>
</body>
</html>
