<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Términos de uso · ServiBarrio</title>
  <link rel="icon" href="<?= u('favicon.ico') ?>">

  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
  <link rel="stylesheet" href="<?= u('resources/css/inicio.css') ?>">
</head>
<body class="landing legal-page">


<a class="skip-link" href="#contenido">Saltar al contenido</a>
<?php if (Auth::usuario()): ?>
  <?php require __DIR__ . '/../../resources/partials/nav_role.php'; ?>
<?php else: ?>
<header class="landing-nav"><a class="landing-brand" href="<?= u('app/paginas/inicio.php') ?>"><img class="sb-brand-logo" src="<?= u('resources/img/icons/logo_servibarrio.png') ?>" alt="" width="44" height="44"><span>ServiBarrio</span></a><div class="header-acciones"><?php require __DIR__ . '/../../resources/partials/back.php'; ?><nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('index.php') ?>">Directorio</a><a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a><a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a></nav></div></header><?php endif; ?>
<main id="contenido" class="section legal">
  <p class="eyebrow">Versión 1 · Proyecto semestral · Panamá</p>
  <h1>Términos de uso</h1>
  <p><strong>Última actualización:</strong> 2026-12-05. Este texto es parte del prototipo académico ServiBarrio. <strong>No constituye asesoría legal.</strong></p>

  <h2>1. Naturaleza del servicio</h2>
  <p>ServiBarrio es un directorio web de servicios de barrio. No es empleador, no contrata profesionales, no garantiza calidad, no actúa como intermediario financiero real y no sustituye pasarela bancaria. Las partes contratan entre sí. Código de Trabajo: ServiBarrio no es empleador.</p>

  <h2>2. Intermediación</h2>
  <p>ServiBarrio facilita información y contacto. Una insignia de verificación informa qué controles se realizaron; no es garantía de resultado. Las reseñas pueden moderarse. Profesionales responden por su trabajo; vecinos por sus solicitudes; admin no responde por contratos privados.</p>

  <h2>3. Mayores de edad y roles</h2>
  <p>Solo usuarios mayores de 18 años pueden registrarse. Quien ofrece servicios debe poder contratar. Los roles son `vecino`, `profesional` y `admin`; el rol `admin` no se concede por autoregistro. No se permiten servicios por menores.</p>

  <h2>4. Cuenta, registro y acceso</h2>
  <p>Registro, login y logout; actualizar perfil; correo confirmado; contraseña protegida; sesiones; protecciones contra acciones no autorizadas; autorización servidor. Usuario responsable de credenciales. Cuenta puede suspenderse por seguridad, fraude, violaciones o riesgo; `activo=0`. No compartir contraseña, token API, `config/config.php`, `.env`, claves privadas.</p>

  <h2>5. Contenido del usuario</h2>
  <p>Usuarios declaran que tienen derechos sobre textos/imágenes. No subir imágenes de otra persona sin permiso. No subir cédula, dirección exacta, datos sensibles, menores, contenido ilegal, difamatorio, odioso, spam, malware. JPG/PNG/WebP/GIF ≤5 MB; URL https; `texto_alt`. Admin puede ocultar/suspender con motivo; derecho de réplica.</p>

  <h2>6. Solicitudes, servicios y responsabilidad</h2>
  <p>No prometer servicio no ofrecido. Profesional define monto y método; solicitud `pendiente`, `aceptada`, `completada`, `cancelada`. Cancelar no borra historial. No usar ServiBarrio para fraude. No publicar números de cédula ni direcciones exactas. No publicar información confidencial.</p>

  <h2>7. Pagos simulados</h2>
  <p>No se procesa dinero real. Pago simulado; orden `pendiente`, `retenido`, `liberado`, `reembolsado`, `cancelado`; `movimientos_pago`; comisión configurable; `Pago` transaccional. No se sustituye pago bancario. Reclamo no suspende historial. Requisito académico no exige registro financiero real. No usar datos bancarios reales.</p>

  <h2>8. Reseñas</h2>
  <p>Reseñas tras cierre `completada`; verdad; sin difamación; sin datos personales; opcional imagen; `texto_alt`; moderación `pendiente`, `publicada`, `oculta`. Una reseña por solicitud; update no borra imagen si no se sube nueva. Reclamos `abierto`, `en_revision`, `resuelto`, `rechazado`; resolución; derecho de réplica.</p>

  <h2>9. Verificación</h2>
  <p>`nivel` 0–4 `Sin verificar`, `Principiante`, `Estudiante`, `Técnico verificado`, `Especialista`; `estado publicado/suspendido/retirado`; `acepta_solicitudes`. No prometer “certificado”, “garantizado”, “profesional titulado” sin evidencia. Admin verifica; no garantiza calidad.</p>

  <h2>10. API</h2>
  <p>API propia para integraciones. Las operaciones restringidas requieren autenticación y permisos. No exponer contraseñas, tokens, claves privadas ni datos sensibles. No usar la API para spam, scraping abusivo ni intentos de acceso sin permiso. La cancelación no borra el historial. La documentación técnica para quienes integren se mantiene en el informe final.</p>

  <h2>11. Portabilidad, GitHub, instalación</h2>
  <p>PHP 8.1+, `pdo_mysql`, `mbstring`, `openssl`; Apache `mod_rewrite`, `AllowOverride All`; MySQL 8.0/MariaDB 10.4+; `config/config.example.php`; `config/config.php` local ignorado; `sql/servibarrio.sql`, `migrations`, `seeds`; README. GitHub compartido no implica credenciales personales. No subir secretos, backups, `.env`, `config.php`, uploads sensibles. La documentación final no expone `sql`. `cron` CLI. `uploads` permisos.</p>

  <h2>12. Documentación y sustentación</h2>
  <p>Proyecto semestral `Guía N°12`, `FC-FISC-1-8-2016`, `Ingeniería Web`, `UTP`, Ing. Vanessa Castillo M.Sc. Grupo de 5 según guía; esta versión UI tiene 4 integrantes; verificar documento final. UWE, mapa, prototipos, arquitectura, BD, API, pruebas, evidencia, limitaciones, conclusiones, referencias. Sustentación ~15 min; todos participan. La documentación legal, de pruebas y de trazabilidad se incorpora al informe final. MVC no obligatorio, separación sí.</p>

  <h2>13. Disponibilidad y responsabilidad</h2>
  <p>Prototipo sin garantía. No disponibilidad 24/7. No responsabilidad por daños indirectos, pérdida de datos externa, servicios de terceros, pagos reales externos, fallos de Apache/MySQL/GitHub, o contenido de usuario. Usuario verifica con profesional. `display_errors Off`. `app.debug=false`. No responsabilidad por uso sin permisos.</p>

  <h2>14. Modificaciones</h2>
  <p>Términos pueden actualizarse. Cambios indicados. Continuar uso tras aviso implica aceptación si legalmente procede. Proyecto académico; no uso producción sin revisión legal. Contacto admin.</p>

  <h2>15. Ley aplicable</h2>
  <p>República de Panamá. Referencia Ley 81 de 2019 datos personales; Ley 51 de 2008/Acodeco; Ley 61 de 2002; Código de Trabajo. Conflictos: ley local prevalece; este texto no reemplaza ley. Derechos no renunciados.</p>

  <p><a class="primary" href="<?= u('app/paginas/privacidad.php') ?>">Ver política de privacidad</a> <a class="ghost" href="<?= u('app/auth/registro.php') ?>">Registro</a> <a class="ghost" href="<?= u('app/paginas/inicio.php') ?>">Inicio</a></p>
</main>
<footer class="landing-footer"><span>ServiBarrio</span><nav><a href="<?= u('app/paginas/inicio.php') ?>">Inicio</a><a href="<?= u('app/paginas/privacidad.php') ?>">Privacidad</a><a href="<?= u('app/paginas/miembros.php') ?>">Miembros</a></nav></footer>
</body>
</html>
