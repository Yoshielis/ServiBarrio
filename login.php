<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Contacto.php';
require __DIR__ . '/src/Validador.php';
Auth::iniciar();

const LOGIN_MAX_INTENTOS = 5;
const LOGIN_VENTANA_MIN  = 15;

$error = '';
$email = '';
$volver = $_GET['volver'] ?? $_POST['volver'] ?? 'index.php';
$volver = str_replace(["\r", "\n", "\0"], '', (string) $volver);
if ($volver === ''
    || str_starts_with($volver, '//')
    || str_starts_with($volver, '\\')
    || preg_match('#^[a-z][a-z0-9+.-]*:#i', $volver)) {
    $volver = 'index.php';
}

function registrarIntento(string $email, bool $exito): void
{
    try {
        Database::get()->prepare('INSERT INTO intentos_login (email, ip, exito) VALUES (?,?,?)')
            ->execute([$email, $_SERVER['REMOTE_ADDR'] ?? null, $exito ? 1 : 0]);
    } catch (Throwable $e) {
    }
}

function intentosFallidos(string $email): int
{
    try {
        $st = Database::get()->prepare(
            'SELECT COUNT(*) FROM intentos_login
              WHERE email = ? AND exito = 0 AND creado_en > DATE_SUB(NOW(), INTERVAL ' . LOGIN_VENTANA_MIN . ' MINUTE)'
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
    } elseif (intentosFallidos($email) >= LOGIN_MAX_INTENTOS) {
        $error = 'Demasiados intentos fallidos. Espera ' . LOGIN_VENTANA_MIN . ' minutos e inténtalo de nuevo.';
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
            Contacto::auditar((int) $u['id'], 'inicio_sesion');
            registrarIntento($email, true);
            try {
                Database::get()->prepare('DELETE FROM intentos_login WHERE email = ? AND exito = 0')->execute([$email]);
            } catch (Throwable $e) {
            }
            header('Location: ' . ($volver ?: 'index.php'));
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
  <meta name="theme-color" content="#e9a63c">
  <link rel="icon" href="img/logo.webp">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth">
<main class="caja-auth">
  <a class="marca-auth" href="index.php">
    <img src="img/logo.webp" alt="" width="68" height="68">
    <span class="nombre-marca">ServiBarrio</span>
    <span class="lema">Servicios de confianza en tu comunidad</span>
  </a>

  <h1>Iniciar sesión</h1>

  <?php if ($error): ?>
    <p class="alerta error" role="alert"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="volver" value="<?= htmlspecialchars($volver) ?>">
    <label for="email">Correo electrónico
      <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>"
             maxlength="150" autocomplete="username" placeholder="tucorreo@ejemplo.com" required>
    </label>
    <label for="password">Contraseña
      <input type="password" id="password" name="password" maxlength="72"
             autocomplete="current-password" required>
    </label>
    <button class="btn bloque">Entrar</button>
  </form>

  <p>¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
  <p class="alerta aviso" style="margin-top:1.25rem">
    <strong>Cuentas de prueba:</strong> vecina@demo.pa · tecnico@demo.pa · admin@demo.pa
    (contraseña <code>Demo1234</code>)
  </p>
  <p class="texto-suave" style="margin:0"><a href="index.php">Volver al inicio</a></p>
</main>
</body>
</html>
