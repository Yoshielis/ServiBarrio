<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$errores = [];
$datos = ['nombre'=>'','email'=>'','telefono'=>'','rol'=>'vecino','categoria_id'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $datos = [
        'nombre'       => trim(postString('nombre')),
        'email'        => trim(postString('email')),
        'telefono'     => trim(postString('telefono')),
        'rol'          => postString('rol', 'vecino'),
        'categoria_id' => postString('categoria_id'),
    ];
    $pass  = postString('password');
    $pass2 = postString('password2');
    $mayor = !empty($_POST['mayor_de_edad']);
    $terminos = !empty($_POST['terminos']);

    $v = (new Validador())
        ->requerido('nombre', $datos['nombre'])->minimo('nombre', $datos['nombre'], 3)
        ->maximo('nombre', $datos['nombre'], 120)
        ->requerido('email', $datos['email'])->email('email', $datos['email'])
        ->maximo('email', $datos['email'], 150)
        ->requerido('telefono', $datos['telefono'])
        ->maximo('telefono', $datos['telefono'], 25)
        ->enLista('rol', $datos['rol'], ['vecino','profesional']);

    if (strlen($pass) < 8) $errores['password'] = 'Mínimo 8 caracteres.';
    if ($pass !== $pass2)  $errores['password2'] = 'Las contraseñas no coinciden.';
    if (!$mayor)    $errores['mayor_de_edad'] = 'Debes confirmar que eres mayor de edad.';
    if (!$terminos) $errores['terminos'] = 'Debes aceptar los términos.';

    // Validar categoría si es profesional
    if ($datos['rol'] === 'profesional') {
        $catId = (int) $datos['categoria_id'];
        if ($catId <= 0) {
            $errores['categoria_id'] = 'Debes elegir una categoría.';
        } else {
            $pdo = Database::get();
            $st = $pdo->prepare('SELECT id FROM categorias WHERE id = ? AND activa = 1');
            $st->execute([$catId]);
            if (!$st->fetch()) {
                $errores['categoria_id'] = 'Categoría no válida.';
            }
        }
    }

    $errores += $v->errores();

    if (!$errores) {
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $st->execute([$datos['email']]);
        if ($st->fetch()) {
            $errores['email'] = 'Ese correo ya está registrado.';
        } else {
            $token = bin2hex(random_bytes(32));
            try {
                $pdo->prepare(
                    'INSERT INTO usuarios (nombre,email,telefono,password_hash,rol,email_confirmado,
                                           token_confirmacion,acepta_terminos_en,mayor_de_edad)
                     VALUES (?,?,?,?,?,0,?,NOW(),1)'
                )->execute([
                    $datos['nombre'], $datos['email'], $datos['telefono'],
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

            if (!$errores) {
                $uid = (int) $pdo->lastInsertId();

                if ($datos['rol'] === 'profesional') {
                    $catId = (int) $datos['categoria_id'];
                    $pdo->prepare(
                        'INSERT INTO profesionales (usuario_id, categoria_id, zona, descripcion, anios_experiencia, nivel, estado)
                         VALUES (?, ?, ?, ?, 0, 0, ?)'
                    )->execute([$uid, $catId, 'Por definir', 'Perfil en construcción.', 'retirado']);
                }
                header('Location: ' . u('app/auth/confirmar.php') . '?pendiente=1&token=' . urlencode($token));
                exit;
            }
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
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
</head>
<body class="auth register-page">
<header class="login-header">
  <a class="auth-brand sb-brand" href="<?= u('app/paginas/inicio.php') ?>">
    <img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44">
    <span>ServiBarrio</span>
  </a>
  <div class="login-header-actions">
    <span>¿Ya tienes cuenta?</span>
    <a class="login-register-link" href="<?= u('app/auth/login.php') ?>">Inicia sesión</a>
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
  </div>
</header>

<main class="caja-auth register-card">
  <p class="eyebrow">Únete a tu comunidad</p>
  <h1>Crear cuenta</h1>
  <p class="register-intro">Completa tus datos para empezar a conectar con los servicios de tu barrio.</p>
  <form method="post" class="registration-form" novalidate>
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">

    <div class="registration-fields">
      <label>Nombre completo
        <input name="nombre" value="<?= htmlspecialchars($datos['nombre']) ?>" autocomplete="name" required maxlength="120">
        <?php if (isset($errores['nombre'])): ?><em class="error"><?= $errores['nombre'] ?></em><?php endif; ?>
      </label>

      <label>Correo electrónico
        <input type="email" name="email" value="<?= htmlspecialchars($datos['email']) ?>" autocomplete="email" required maxlength="150">
        <?php if (isset($errores['email'])): ?><em class="error"><?= $errores['email'] ?></em><?php endif; ?>
      </label>

      <label>Teléfono
        <input type="tel" name="telefono" value="<?= htmlspecialchars($datos['telefono']) ?>" autocomplete="tel" required maxlength="25">
        <?php if (isset($errores['telefono'])): ?><em class="error"><?= $errores['telefono'] ?></em><?php endif; ?>
      </label>

      <fieldset class="registration-role">
        <legend>Quiero registrarme como</legend>
        <div class="registration-role-options">
          <label><input type="radio" name="rol" value="vecino" <?= $datos['rol']==='vecino'?'checked':'' ?>> Vecino</label>
          <label><input type="radio" name="rol" value="profesional" <?= $datos['rol']==='profesional'?'checked':'' ?>> Profesional</label>
        </div>
      </fieldset>

      <div class="registration-field categoria-field" id="categoria-field" style="<?= $datos['rol'] !== 'profesional' ? 'display:none' : '' ?>">
        <label>Categoría principal
          <select name="categoria_id" required>
            <option value="">Elige tu especialidad</option>
            <?php
            $pdo = Database::get();
            $cats = $pdo->query('SELECT id, nombre FROM categorias WHERE activa = 1 ORDER BY nombre')->fetchAll();
            foreach ($cats as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) $datos['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errores['categoria_id'])): ?><em class="error"><?= $errores['categoria_id'] ?></em><?php endif; ?>
        </label>
      </div>

      <div class="registration-field">
        <label for="registro-password">Contraseña</label>
        <div class="password-field">
          <input id="registro-password" type="password" name="password" autocomplete="new-password" required>
          <button type="button" class="password-toggle" data-password-toggle aria-controls="registro-password"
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
        <?php if (isset($errores['password'])): ?><em class="error"><?= $errores['password'] ?></em><?php endif; ?>
      </div>

      <div class="registration-field">
        <label for="registro-password2">Repetir contraseña</label>
        <div class="password-field">
          <input id="registro-password2" type="password" name="password2" autocomplete="new-password" required>
          <button type="button" class="password-toggle" data-password-toggle aria-controls="registro-password2"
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
        <?php if (isset($errores['password2'])): ?><em class="error"><?= $errores['password2'] ?></em><?php endif; ?>
      </div>
    </div>

    <div class="registration-consents">
      <label class="check">
        <input type="checkbox" name="mayor_de_edad" <?= !empty($_POST['mayor_de_edad'])?'checked':'' ?>>
        <span>Confirmo que soy mayor de edad</span>
        <?php if (isset($errores['mayor_de_edad'])): ?><em class="error"><?= $errores['mayor_de_edad'] ?></em><?php endif; ?>
      </label>

      <label class="check">
        <input type="checkbox" name="terminos" <?= !empty($_POST['terminos'])?'checked':'' ?>>
        <span>Acepto los <a href="<?= u('app/paginas/terminos.php') ?>" target="_blank">términos</a> y la <a href="<?= u('app/paginas/privacidad.php') ?>" target="_blank">política de privacidad</a></span>
        <?php if (isset($errores['terminos'])): ?><em class="error"><?= $errores['terminos'] ?></em><?php endif; ?>
      </label>
    </div>

      <button class="btn registration-submit">Crear cuenta</button>
    </form>
  <p class="register-login-link">¿Ya tienes cuenta? <a href="<?= u('app/auth/login.php') ?>">Inicia sesión</a></p>
</main>
<script src="<?= u('resources/js/password-toggle.js') ?>" defer></script>
<script>
document.querySelectorAll('input[name="rol"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        var field = document.getElementById('categoria-field');
        var select = field ? field.querySelector('select') : null;
        if (this.value === 'profesional') {
            field.style.display = '';
            if (select) select.required = true;
        } else {
            field.style.display = 'none';
            if (select) select.required = false;
        }
    });
});
</script>
</body>
</html>
