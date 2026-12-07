<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirSesion();

$u = Auth::usuario();
$pdo = Database::get();
$mensajes = [];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'perfil') {
        $nombre = trim($_POST['nombre'] ?? '');
        $v = (new Validador())->requerido('nombre', $nombre)->minimo('nombre', $nombre, 3);
        if ($v->ok()) {
            $pdo->prepare('UPDATE usuarios SET nombre = ? WHERE id = ?')->execute([$nombre, $u['id']]);
            $_SESSION['usuario']['nombre'] = $nombre;
            Contacto::auditar((int) $u['id'], 'cambio_nombre', $nombre);
            $mensajes[] = 'Nombre actualizado.';
        } else {
            $errores += $v->errores();
        }
    }

    if ($accion === 'contacto') {
        $campo = $_POST['campo'] ?? '';
        $valor = trim($_POST['valor'] ?? '');
        if ($campo === 'email') {
            $v = (new Validador())->requerido('email', $valor)->email('email', $valor);
            if ($v->ok() && Contacto::emailEnUso($valor, (int) $u['id'])) {
                $errores['email'] = 'Ese correo ya está registrado.';
            }
        } elseif ($campo === 'telefono') {
            $v = (new Validador())->requerido('telefono', $valor);
        } else {
            $errores['campo'] = 'Campo no permitido.';
        }
        if (!$errores) {
            $codigo = Contacto::solicitarCambio((int) $u['id'], $campo, $valor);
            $cfg = require __DIR__ . '/../../config/config.php';
            if (!empty($cfg['app']['mostrar_codigos'])) {
                // Solo para desarrollo/demostración: en producción se envía por correo o SMS.
                $mensajes[] = 'Modo demostración: el código de confirmación es ' . $codigo . '.';
            } else {
                $mensajes[] = 'Te enviamos un código para confirmar el cambio.';
            }
        }
    }

    if ($accion === 'confirmar') {
        $r = Contacto::confirmar((int) $u['id'], trim($_POST['codigo'] ?? ''));
        if ($r === true) {
            $mensajes[] = 'Cambio confirmado.';
            $st = $pdo->prepare('SELECT nombre, email, rol FROM usuarios WHERE id = ?');
            $st->execute([$u['id']]);
            $f = $st->fetch();
            $_SESSION['usuario']['email'] = $f['email'];
            $_SESSION['usuario']['nombre'] = $f['nombre'];
        } else {
            $errores['codigo'] = $r;
        }
    }

    if ($accion === 'imagen_perfil') {
        $imagenUrl = trim((string) ($_POST['imagen_url'] ?? ''));
        $textoAlt = trim((string) ($_POST['texto_alt'] ?? ''));
        $imagenSubida = null;

        try {
            if (isset($_FILES['imagen'])) {
                $imagenSubida = Imagen::guardar($_FILES['imagen'], 'perfiles');
            }
        } catch (RuntimeException $e) {
            $errores['imagen'] = $e->getMessage();
        }

        $imagenUrlNormalizada = Imagen::normalizar($imagenUrl);
        if ($imagenUrl !== '' && $imagenUrlNormalizada === null && !isset($errores['imagen'])) {
            $errores['imagen'] = 'La URL de imagen no es válida.';
        }

        if (!$errores) {
            $imagen = $imagenSubida ?? $imagenUrlNormalizada;
            if ($imagen === null) {
                $errores['imagen'] = 'Selecciona una imagen o indica una URL https.';
            } else {
                if ($textoAlt === '') $textoAlt = (string) $u['nombre'];
                $pdo->prepare('UPDATE usuarios SET imagen = ?, texto_alt = ? WHERE id = ?')
                    ->execute([$imagen, mb_substr($textoAlt, 0, 160), $u['id']]);
                Contacto::auditar((int) $u['id'], 'cambio_imagen_perfil');
                $mensajes[] = 'Imagen de perfil actualizada.';
            }
        }
    }

    if ($accion === 'quitar_imagen_perfil') {
        $pdo->prepare('UPDATE usuarios SET imagen = NULL, texto_alt = NULL WHERE id = ?')->execute([$u['id']]);
        Contacto::auditar((int) $u['id'], 'quitar_imagen_perfil');
        $mensajes[] = 'Imagen de perfil eliminada.';
    }

    if ($accion === 'password') {
        $actual = $_POST['actual'] ?? '';
        $nueva  = $_POST['nueva'] ?? '';
        $nueva2 = $_POST['nueva2'] ?? '';
        if (!password_verify($actual, Auth::hashActual())) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
        } elseif (strlen($nueva) < 8) {
            $errores['nueva'] = 'Mínimo 8 caracteres.';
        } elseif ($nueva !== $nueva2) {
            $errores['nueva2'] = 'No coinciden.';
        } else {
            $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            Contacto::auditar((int) $u['id'], 'cambio_password');
            $mensajes[] = 'Contraseña actualizada.';
        }
    }
}

$st = $pdo->prepare('SELECT nombre, email, telefono, rol, creado_en, imagen, texto_alt FROM usuarios WHERE id = ?');
$st->execute([$u['id']]);
$perfil = $st->fetch();
$pendiente = Contacto::pendiente((int) $u['id']);

$st = $pdo->prepare(
    'SELECT accion, detalle, creado_en FROM auditoria_cuenta
      WHERE usuario_id = ? ORDER BY id DESC LIMIT 10'
);
$st->execute([$u['id']]);
$historial = $st->fetchAll();
?>

<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi cuenta · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../resources/partials/nav_role.php'; ?>

<main class="cuenta">

  <section class="perfil-cabecera">
    <div class="avatar avatar-imagen" aria-hidden="true">
      <?php if (!empty($perfil['imagen'])): ?>
        <img src="<?= htmlspecialchars(Imagen::url((string) $perfil['imagen']), ENT_QUOTES, 'UTF-8') ?>"
             alt="<?= htmlspecialchars((string) ($perfil['texto_alt'] ?: $perfil['nombre']), ENT_QUOTES, 'UTF-8') ?>">
      <?php else: ?>
        <?= htmlspecialchars(mb_strtoupper(mb_substr($perfil['nombre'], 0, 1))) ?>
      <?php endif; ?>
    </div>
    <div class="perfil-datos">
      <h1><?= htmlspecialchars($perfil['nombre']) ?></h1>
      <p class="perfil-meta">
        <?= htmlspecialchars($perfil['email']) ?> ·
        <?= htmlspecialchars($perfil['telefono']) ?>
      </p>
      <span class="chip chip-<?= htmlspecialchars($perfil['rol']) ?>">
        <?= htmlspecialchars(ucfirst($perfil['rol'])) ?>
      </span>
      <span class="perfil-desde">
        Miembro desde <?= htmlspecialchars(date('d/m/Y', strtotime($perfil['creado_en']))) ?>
      </span>
    </div>
  </section>

  <?php if ($mensajes): ?>
    <div class="alertas">
      <?php foreach ($mensajes as $m): ?>
        <p class="exito"><?= htmlspecialchars($m) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($errores): ?>
    <div class="alertas">
      <?php foreach ($errores as $campo => $e): ?>
        <p class="error"><?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>



  <details id="configuracion" class="tarjeta tarjeta-ancha profile-config">
    <summary aria-label="Abrir configuración">
      <svg class="config-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.05.05-2 2-.05-.05A1.7 1.7 0 0 0 15.9 18l-.14.8h-.42l-.14-.8a1.7 1.7 0 0 0-1.84-1.25l-.05.05-2-2 .05-.05A1.7 1.7 0 0 0 10 15l-.8-.14v-.42l.8-.14a1.7 1.7 0 0 0 1.25-1.84l-.05-.05 2-2 .05.05A1.7 1.7 0 0 0 14 9l.14-.8h.42l.14.8a1.7 1.7 0 0 0 1.84 1.25l.05-.05 2 2-.05.05A1.7 1.7 0 0 0 18.6 13l.8.14v.42l-.8.14Z"/></svg>
      <span>Configuración</span><small>Foto, contraseña, datos y seguridad</small>
    </summary>
    

    <section class="tarjeta">
      <h2>Contraseña</h2>
      <p class="tarjeta-nota">Mínimo 8 caracteres. Se guarda cifrada.</p>
      <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="password">
        <div class="password-form-field">
          <label for="cuenta-password-actual">Contraseña actual</label>
          <div class="password-field">
            <input id="cuenta-password-actual" type="password" name="actual" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="cuenta-password-actual"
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
        </div>
        <div class="password-form-field">
          <label for="cuenta-password-nueva">Nueva contraseña</label>
          <div class="password-field">
            <input id="cuenta-password-nueva" type="password" name="nueva" autocomplete="new-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="cuenta-password-nueva"
                    aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
              <svg class="password-toggle-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <g data-eye-open>
                  <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5-6.75-9.75-6.75S2.25 12 2.25 12Z"/>
                  <circle cx="12" cy="12" r="3"/>
                </g>
                <g data-eye-hidden hidden>
                  <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5-6.75-9.75 6.75S2.25 12 2.25 12Z"/>
                  <circle cx="12" cy="12" r="3"/>
                  <path d="m3 3 18 18"/>
                </g>
              </svg>
            </button>
          </div>
        </div>
        <div class="password-form-field">
          <label for="cuenta-password-repetir">Repetir nueva</label>
          <div class="password-field">
            <input id="cuenta-password-repetir" type="password" name="nueva2" autocomplete="new-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="cuenta-password-repetir"
                    aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
              <svg class="password-toggle-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <g data-eye-open>
                  <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5-6.75-9.75-6.75S2.25 12 2.25 12Z"/>
                  <circle cx="12" cy="12" r="3"/>
                </g>
                <g data-eye-hidden hidden>
                  <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5-6.75-9.75-6.75S2.25 12 2.25 12Z"/>
                  <circle cx="12" cy="12" r="3"/>
                  <path d="m3 3 18 18"/>
                </g>
              </svg>
            </button>
          </div>
        </div>
        <button class="btn">Cambiar contraseña</button>
      </form>
    </section>
    <div class="config-opciones">
      <details id="mi-perfil" class="config-opcion profile-image-card" name="config-perfil">
        <summary>Editar foto de perfil</summary>
        <div class="config-opcion-cuerpo">
    <p class="tarjeta-nota">Edita tus datos, cambia tu imagen o añade fotos. JPG, PNG, WebP o GIF, máximo 5 MB; también admite URL https.</p>

    <form method="post" enctype="multipart/form-data" class="formulario profile-image-form">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="imagen_perfil">
      <label>
        <span>Subir nueva imagen de perfil</span>
        <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp,image/gif">
      </label>
      <label>
        <span>O URL https de la imagen</span>
        <input type="url" name="imagen_url" placeholder="https://...">
      </label>
      <label>
        <span>Texto alternativo</span>
        <input name="texto_alt" maxlength="160" value="<?= htmlspecialchars((string) ($perfil['texto_alt'] ?: $perfil['nombre']), ENT_QUOTES, 'UTF-8') ?>">
      </label>
      <button class="btn">Guardar imagen</button>
    </form>

    <?php if (!empty($perfil['imagen'])): ?>
      <form method="post" class="formulario-inline" onsubmit="return confirm('¿Quitar tu imagen de perfil?');">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="quitar_imagen_perfil">
        <button class="btn secundario">Quitar imagen</button>
      </form>
    <?php endif; ?>
        </div>
      </details>

      <details class="config-opcion" name="config-perfil">
        <summary>Editar contraseña</summary>
        <div class="config-opcion-cuerpo">
      <p class="tarjeta-nota">Mínimo 8 caracteres. Se guarda cifrada.</p>
      <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="password">
        <div class="password-form-field">
          <label for="cuenta-password-actual">Contraseña actual</label>
          <div class="password-field">
            <input id="cuenta-password-actual" type="password" name="actual" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="cuenta-password-actual"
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
        </div>
        <div class="password-form-field">
          <label for="cuenta-password-nueva">Nueva contraseña</label>
          <div class="password-field">
            <input id="cuenta-password-nueva" type="password" name="nueva" autocomplete="new-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="cuenta-password-nueva"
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
        </div>
        <div class="password-form-field">
          <label for="cuenta-password-repetir">Repetir nueva</label>
          <div class="password-field">
            <input id="cuenta-password-repetir" type="password" name="nueva2" autocomplete="new-password" required>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="cuenta-password-repetir"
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
        </div>
        <button class="btn">Cambiar contraseña</button>
      </form>
        </div>
      </details>

      

      <details class="config-opcion" name="config-perfil">
        <summary>Datos básicos</summary>
        <div class="config-opcion-cuerpo">
          <p class="tarjeta-nota">Es el nombre que ven los vecinos en tu perfil.</p>
          <form method="post" class="formulario">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="accion" value="perfil">
            <label>
              <span>Nombre completo</span>
              <input name="nombre" value="<?= htmlspecialchars($perfil['nombre']) ?>" required>
            </label>
            <button class="btn">Guardar cambios</button>
          </form>
        </div>
      </details>
      
      <details class="config-opcion" name="config-perfil"<?= $pendiente ? ' open' : '' ?>>
        <summary>Correo y teléfono</summary>
        <div class="config-opcion-cuerpo">
          <p class="tarjeta-nota">
            Por seguridad, cada cambio se confirma con un código de 6 dígitos que vence en 15 minutos.
          </p>

          <?php if ($pendiente): ?>
            <div class="aviso-pendiente">
              <p>
                Cambio pendiente de <strong><?= htmlspecialchars($pendiente['campo']) ?></strong> a
                <strong><?= htmlspecialchars($pendiente['valor_nuevo']) ?></strong>.
              </p>
              <form method="post" class="formulario formulario-inline">
                <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
                <input type="hidden" name="accion" value="confirmar">
                <label>
                  <span>Código recibido</span>
                  <input name="codigo" inputmode="numeric" maxlength="6" placeholder="000000"
                         class="input-codigo" required>
                </label>
                <button class="btn">Confirmar cambio</button>
              </form>
            </div>
          <?php endif; ?>

          <div class="contacto-grid">
            <form method="post" class="formulario">
              <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
              <input type="hidden" name="accion" value="contacto">
              <input type="hidden" name="campo" value="email">
              <label>
                <span>Nuevo correo</span>
                <input type="email" name="valor" placeholder="tucorreo@ejemplo.com" required>
              </label>
              <button class="btn secundario">Cambiar correo</button>
            </form>

            <form method="post" class="formulario">
              <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
              <input type="hidden" name="accion" value="contacto">
              <input type="hidden" name="campo" value="telefono">
              <label>
                <span>Nuevo teléfono</span>
                <input name="valor" placeholder="6000-0000" required>
              </label>
              <button class="btn secundario">Cambiar teléfono</button>
            </form>
          </div>
        </div>
      </details>

      <details class="config-opcion" name="config-perfil">
        <summary>Actividad reciente</summary>
        <div class="config-opcion-cuerpo">
          <?php if (!$historial): ?>
            <p class="vacio">Todavía no hay movimientos en tu cuenta.</p>
          <?php else: ?>
            <ul class="historial">
              <?php foreach ($historial as $h): ?>
                <li>
                  <span class="historial-punto" aria-hidden="true"></span>
                  <div>
                    <strong><?= htmlspecialchars(str_replace('_', ' ', $h['accion'])) ?></strong>
                    <?php if ($h['detalle']): ?>
                      <span class="historial-detalle"><?= htmlspecialchars($h['detalle']) ?></span>
                    <?php endif; ?>
                    <time><?= htmlspecialchars(date('d/m/Y · H:i', strtotime($h['creado_en']))) ?></time>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </details>

    </div>
  </details>
</main>
<script src="<?= u('resources/js/password-toggle.js') ?>" defer></script>
</body>
</html>
