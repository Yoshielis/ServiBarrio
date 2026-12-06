<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$errores = [];
$datos = ['nombre'=>'','email'=>'','telefono'=>'','rol'=>'vecino'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $datos = [
        'nombre'   => trim($_POST['nombre'] ?? ''),
        'email'    => strtolower(trim($_POST['email'] ?? '')),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'rol'      => $_POST['rol'] ?? 'vecino',
    ];
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $mayor = isset($_POST['mayor_de_edad']);
    $terminos = isset($_POST['terminos']);

    $v = (new Validador())
        ->requerido('nombre', $datos['nombre'])->minimo('nombre', $datos['nombre'], 3)
        ->maximo('nombre', $datos['nombre'], 120)
        ->requerido('email', $datos['email'])->emailPermitido('email', $datos['email'])
        ->requerido('telefono', $datos['telefono'])->telefono('telefono', $datos['telefono'])
        ->enLista('rol', $datos['rol'], ['vecino','profesional']);

    if (strlen($pass) < 8) $errores['password'] = 'Mínimo 8 caracteres.';
    if (strlen($pass) > 72) $errores['password'] = 'Máximo 72 caracteres.';
    if ($pass !== $pass2)  $errores['password2'] = 'Las contraseñas no coinciden.';
    if (!$mayor)    $errores['mayor_de_edad'] = 'Debes confirmar que eres mayor de edad.';
    if (!$terminos) $errores['terminos'] = 'Debes aceptar los términos.';

    $errores += $v->errores();

    if (!$errores) {
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $st->execute([$datos['email']]);
        if ($st->fetch()) {
            $errores['email'] = 'Ese correo ya está registrado.';
        } else {
            $telefono = Validador::normalizarTelefono($datos['telefono']);
            $token = bin2hex(random_bytes(32));
            try {
                $pdo->prepare(
                    'INSERT INTO usuarios (nombre,email,telefono,password_hash,rol,email_confirmado,
                                           token_confirmacion,acepta_terminos_en,mayor_de_edad)
                     VALUES (?,?,?,?,?,0,?,NOW(),1)'
                )->execute([
                    $datos['nombre'], $datos['email'], $telefono,
                    password_hash($pass, PASSWORD_DEFAULT), $datos['rol'], $token,
                ]);
            } catch (PDOException $e) {
                // Carrera: otra petición registró el mismo correo entre la
                // comprobación anterior y este INSERT (índice UNIQUE).
                if ((string) $e->getCode() === '23000') {
                    $errores['email'] = 'Ese correo ya está registrado.';
                } else {
                    throw $e;
                }
            }
            $uid = (int) $pdo->lastInsertId();

            if ($datos['rol'] === 'profesional') {
                $pdo->prepare(
                    'INSERT INTO profesionales (usuario_id, categoria_id, zona, descripcion, anios_experiencia, nivel, estado)
                     VALUES (?, 1, ?, ?, 0, 0, ?)'
                )->execute([$uid, 'Por definir', 'Perfil en construcción.', 'retirado']);
            }
            header('Location: ' . u('app/auth/confirmar.php') . '?pendiente=1&token=' . urlencode($token));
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
  <title>Crear cuenta · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="auth">
<div class="auth-topbar"><?php require __DIR__ . '/../../resources/partials/back.php'; ?></div>
<a class="auth-brand sb-brand" href="<?= u('app/paginas/inicio.php') ?>"><img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44"><span>ServiBarrio</span></a>


<main class="caja-auth">
  <h1>Crear cuenta</h1>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">

    <label>Nombre completo
      <input name="nombre" maxlength="120" value="<?= htmlspecialchars($datos['nombre']) ?>" required>
      <?php if (isset($errores['nombre'])): ?><em class="error"><?= $errores['nombre'] ?></em><?php endif; ?>
    </label>

    <label>Correo electrónico
      <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($datos['email']) ?>" required>
      <?php if (isset($errores['email'])): ?><em class="error"><?= $errores['email'] ?></em><?php endif; ?>
    </label>
    <p class="nota">Aceptamos correos de <?= e(Validador::listaDominios()) ?>.</p>

    <label>Teléfono
      <input name="telefono" maxlength="25" inputmode="tel" placeholder="6123-4567" value="<?= htmlspecialchars($datos['telefono']) ?>" required>
      <?php if (isset($errores['telefono'])): ?><em class="error"><?= $errores['telefono'] ?></em><?php endif; ?>
    </label>

    <fieldset>
      <legend>Quiero registrarme como</legend>
      <label><input type="radio" name="rol" value="vecino" <?= $datos['rol']==='vecino'?'checked':'' ?>> Vecino</label>
      <label><input type="radio" name="rol" value="profesional" <?= $datos['rol']==='profesional'?'checked':'' ?>> Profesional</label>
    </fieldset>

    <label>Contraseña
      <input type="password" name="password" minlength="8" maxlength="72" required>
      <?php if (isset($errores['password'])): ?><em class="error"><?= $errores['password'] ?></em><?php endif; ?>
    </label>

    <label>Repetir contraseña
      <input type="password" name="password2" minlength="8" maxlength="72" required>
      <?php if (isset($errores['password2'])): ?><em class="error"><?= $errores['password2'] ?></em><?php endif; ?>
    </label>

    <label class="check">
      <input type="checkbox" name="mayor_de_edad" <?= isset($_POST['mayor_de_edad'])?'checked':'' ?>>
      Confirmo que soy mayor de edad
      <?php if (isset($errores['mayor_de_edad'])): ?><em class="error"><?= $errores['mayor_de_edad'] ?></em><?php endif; ?>
    </label>

    <label class="check">
      <input type="checkbox" name="terminos" <?= isset($_POST['terminos'])?'checked':'' ?>>
      Acepto los <a href="<?= u('docs/legal.md') ?>" target="_blank">términos</a> y la <a href="<?= u('docs/legal.md') ?>" target="_blank">política de privacidad</a>
      <?php if (isset($errores['terminos'])): ?><em class="error"><?= $errores['terminos'] ?></em><?php endif; ?>
    </label>

    <button class="btn">Crear cuenta</button>
  </form>
  <p>¿Ya tienes cuenta? <a href="<?= u('app/auth/login.php') ?>">Inicia sesión</a></p>
</main>
</body>
</html>
