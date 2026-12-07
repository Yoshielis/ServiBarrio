<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Política de privacidad · ServiBarrio</title>
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
</head>
<body class="landing legal-page">


<a class="skip-link" href="#contenido">Saltar al contenido</a>
<?php if (Auth::usuario()): ?>
  <?php require __DIR__ . '/../../resources/partials/nav_role.php'; ?>
<?php else: ?>
<header class="landing-nav">
  <a class="landing-brand" href="<?= u('app/paginas/inicio.php') ?>"><img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44"><span>ServiBarrio</span></a>
  <div class="header-acciones">
    <?php require __DIR__ . '/../../resources/partials/back.php'; ?>
    <nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('index.php') ?>">Directorio</a><a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a><a href="<?= u('app/paginas/terminos.php') ?>">Términos</a></nav>
  </div>
</header><?php endif; ?>
<main id="contenido" class="section legal">
  <p class="eyebrow">Datos personales · Ley 81 de 2019 · Panamá</p>
  <h1>Política de privacidad</h1>
  <p><strong>Última actualización:</strong> 2026-12-05. Texto del prototipo académico. <strong>No es asesoría legal.</strong></p>

  <h2>1. Responsable y contacto</h2>
  <p>
    Responsable: proyecto semestral ServiBarrio / grupo académico. Indica el responsable real antes de publicar.
    Contacto para ejercer derechos sobre datos personales: administrador; `mi-cuenta.php`; `reclamo_abrir.php`; `ServiBarrio-Semestral.docx (Cumplimiento legal)`.
    No se inventa correo ni teléfono. Si se publica, incluye canal claro y plazo.
  </p>

  <h2>2. Datos que trata</h2>
  <ul>
    <li><strong>Cuenta `usuarios`:</strong> nombre, email, teléfono, `password_hash`, `rol`, `nivel`, `activo`, `email_confirmado`, `token_confirmacion`, `acepta_terminos_en`, `mayor_de_edad`, `creado_en`. La contraseña no se guarda plana.</li>
    <li><strong>Profesional:</strong> `profesionales`, `usuarios`, `categorias`, zona, descripción, experiencia, `nivel`, `nivel_actualizado_en`, `acepta_solicitudes`, `estado`, `servicios`, `portafolio`, `ascensos`, `revisado_por`, `nota_admin`. Documentos de expediente, si se añaden, requieren cifrado/acceso restringido.</li>
    <li><strong>Solicitud `solicitudes`:</strong> usuario, profesional, descripción, dirección, fecha servicio, método, `monto_acordado`, `metodo_pago`, `estado`, `creado_en`. No es información pública.</li>
    <li><strong>Pago simulado:</strong> `ordenes_pago`, `movimientos_pago`, `metodos_pago`, `reclamos`; referencia, monto, comisión, método, estado, pasarela, ID, fechas. No se procesa dinero real ni se piden datos bancarios.</li>
    <li><strong>Reseña `resenas`:</strong> solicitud, profesional, autor, calificación, comentario, `estado`, `creado_en`, `imagen`, `texto_alt`. No número de cédula ni dirección exacta.</li>
    <li><strong>Portafolio `portafolio`:</strong> título, descripción, `imagen`, `texto_alt`, `visible`, `solicitud_id`, `profesional_id`, `creado_en`. Archivos `uploads`. JPG/PNG/WebP/GIF ≤5 MB; URL `https`; `Imagen::guardar`. No subir imágenes sin derechos ni datos sensibles.</li>
    <li><strong>Contacto `cambios_contacto`:</strong> campo, `valor_nuevo`, `codigo_hash`, expiración, `usado`, fecha. Código de 6 dígitos, 15 min, hash. No se guarda código plano.</li>
    <li><strong>API `api_tokens`:</strong> `token_hash`, `usuario_id`, `expira_en`, `creado_en`. Token de 48 caracteres hex, SHA-256, 12h. autenticación. No `password_hash` ni token en respuesta.</li>
    <li><strong>Seguridad/auditoría:</strong> `auditoria_cuenta`, acción, detalle, IP, fecha; sesión PHP, protección contra acciones no autorizadas, logs. No registrar contraseñas, códigos, tokens ni secretos. dirección IP; autenticación.</li>
    <li><strong>Miembros `miembros.php`:</strong> nombre, rol, bio, contribución, imagen, email/GitHub si se añade. No cédula, dirección exacta ni datos sensibles. No inventar personas.</li>
    <li><strong>Técnico:</strong> `config/config.php`, `.env`, variables `SERVIBARRIO_DB_*`, claves privadas, backups no versionados; `Database`, PDO; `sql`; `GitHub`. No son “datos públicos”.</li>
  </ul>

  <h2>3. Finalidad</h2>
  <p>
    Registro y autenticación; perfil; contacto; solicitudes; servicios; portafolio; reseñas; verificación; reclamos; pagos simulados; moderación admin; API; seguridad; auditoría; entrega académica.
    No venta de datos, no publicidad, no `Pago` real, no exposición de cédula ni dirección exacta.
  </p>

  <h2>4. Bases de tratamiento</h2>
  <p>Consentimiento informado; ejecución; obligación legal; interés legítimo de seguridad. `acepta_terminos_en`, `mayor_de_edad`, `email_confirmado`, `registro`, `ServiBarrio-Semestral.docx (Cumplimiento legal)`, `admin`. No renuncia a derechos no renunciables.</p>

  <h2>5. Público vs no público</h2>
  <p>
    Público: nombre profesional, zona, categoría, descripción, nivel, experiencia, servicios, portafolio visible, reseñas publicadas, estado relevante.
    No público: email, teléfono, dirección solicitud, datos de pago, `password_hash`, token, protección contra acciones no autorizadas, `auditoria_cuenta`, `reclamo`, `cambios_contacto`, `config`, `sql`, `docs`, logs. API no expone contraseñas ni información sensible.
  </p>

  <h2>6. Conservación</h2>
  <p>
    Prototipo sin retención completa. Cuenta hasta cancelar; `activo=0`; `token_confirmacion=NULL`; `cambios_contacto` 15 min; API 12h; logs no Git; historial de solicitud/pago/reclamo no se borra indiscriminadamente; la cancelación es lógica.
    `ServiBarrio-Semestral.docx (Cumplimiento legal)` incorpora la nota sobre 24 meses inactividad para documentos expediente si existen. Reseñas/reclamos moderación; no borrado automático documentado. `uploads` requiere limpieza.
  </p>

  <h2>7. Destinatarios y acceso</h2>
  <p>
    Vecino, profesional, admin según `Auth::exigirRol`; no `cédula`; no `password`. API con token/roles. Apache/PHP/MySQL; hosting; GitHub; XAMPP.
    `config/config.php`, `.env`, claves, backups no se publican. `sql/` protegido o fuera web root en producción; `docs` no interno. `.htaccess`.
  </p>

  <h2>8. Transferencias y proveedores</h2>
  <p>
    Apache/PHP local; MySQL/MariaDB; GitHub; XAMPP; hosting; `SERVIBARRIO_DB_*`. No `Google`, no `CDN`, no `tracking`, no publicidad, no pasarela real. `mail`/email/SMS no se envía sin proveedor configurado.
    `Pago` simulado; no `SQL` externo. No se versionan secretos. Hosting/proveedores tienen reglas propias.
  </p>

  <h2>9. Derechos del titular</h2>
  <p>
    Acceso, rectificación, supresión, oposición, información, consentimiento. `mi-cuenta.php`, `Contacto::solicitarCambio`, `cambios_contacto`, `confirmar_contacto.php`, correo/teléfono con `hash`, `admin`, `reclamo`. No renuncia a derechos.
    Actualizar perfil no es `password`. Cambios `email` `email_confirmado`. No se expone `cédula`. No se borra historial obligatorio; cancelación lógica.
  </p>

  <h2>10. Imágenes y documentos</h2>
  <p>
    `portafolio`, `resenas`, `Imagen`, `uploads`, `texto_alt`, no `javascript`, no `data`, no `//`, no malware. No subir cédula, dirección exacta, menores, documentos ajenos ni datos sensibles. `Require all denied` no ejecuta PHP en uploads. `uploads` no Git salvo imagen demo explícita.
  </p>

  <h2>11. Cookies y sesión</h2>
  <p>
    Solo sesión `PHPSESSID`; protección contra acciones no autorizadas; no `tracking`, no `publicidad`, no `Google`, no `CDN`, no `localStorage` obligatorio. `session.cookie_httponly=1`, `samesite=Lax`, `secure` en HTTPS, `strict`, `session_regenerate_id`.
    `display_errors Off`. `app.debug=false`. `https`.
  </p>

  <h2>12. Seguridad</h2>
  <p>PDO prepared; `password_hash`/`password_verify`; `hash_equals`; protección contra acciones no autorizadas; `Auth`; `.htaccess`; no secretos; `config/config.php`, `.env`, claves privadas, `config.example` sin credenciales. `api_tokens` `token_hash`. `sql` protegida. `ServiBarrio-Semestral.docx (Cumplimiento legal)` no sustituye seguridad.</p>

  <h2>13. Menores</h2>
  <p>No se permite que menores de 18 años ofrezcan servicios. `mayor_de_edad` obligatorio. No se procesan menores ni documentos de menores. No se publica cédula.</p>

  <h2>14. Cambios</h2>
  <p>Política puede actualizarse; fecha; cambios. Ver `ServiBarrio-Semestral.docx (Cumplimiento legal)`, `ServiBarrio-Semestral.docx (Pruebas y resultados)`, `ServiBarrio-Semestral.docx (Tabla de trazabilidad)`, `ServiBarrio-Semestral.docx (Documentación de la API)`, `README`, `terminos.php`. No sustituye ley ni revisión legal.</p>

  <p><a class="primary" href="<?= u('app/paginas/terminos.php') ?>">Ver términos</a> <a class="ghost" href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a> <a class="ghost" href="<?= u('app/paginas/inicio.php') ?>">Inicio</a></p>
</main>
<footer class="landing-footer"><span>ServiBarrio</span><nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('app/paginas/terminos.php') ?>">Términos</a><a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a></nav></footer>
</body>
</html>
