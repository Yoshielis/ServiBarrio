<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Validador.php';
require_once __DIR__ . '/src/Imagen.php';
require_once __DIR__ . '/src/Pago.php';
require_once __DIR__ . '/src/Contacto.php';

// PHP permite enviar `nombre[]`; rechazar arrays evita TypeError en formularios.
foreach ($_POST as $key => $value) {
    if (is_array($value)) {
        $_POST[$key] = '';
    } elseif ($value === null) {
        $_POST[$key] = '';
    } elseif (!is_string($value)) {
        $_POST[$key] = (string) $value;
    }
}

Auth::iniciar();
date_default_timezone_set('America/Panama');

/** Escapa texto para HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Lee un campo POST escalar como string. */
function postString(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

/** Convierte DATETIME guardado en UTC a hora local (America/Panama). */
function hora_db(?string $valor, string $formato): string
{
    if ($valor === null || trim($valor) === '') return '';
    try {
        return (new DateTimeImmutable($valor, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('America/Panama'))
            ->format($formato);
    } catch (Exception $e) {
        return '';
    }
}

/** URL absoluta a un archivo de la app, sin depender del directorio actual. */
function u(string $path = ''): string
{
    $base = Auth::baseUrl();
    $path = ltrim($path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . $path;
}
