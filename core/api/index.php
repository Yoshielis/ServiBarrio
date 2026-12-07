<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function responder(int $codigo, array $cuerpo): never
{
    http_response_code($codigo);
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function entrada(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $d = json_decode($raw, true);
    if (!is_array($d)) responder(400, ['error' => 'JSON inválido.']);
    return $d;
}

$metodo  = $_SERVER['REQUEST_METHOD'];
$ruta    = trim($_SERVER['PATH_INFO'] ?? '', '/');
$partes  = $ruta === '' ? [] : explode('/', $ruta);
if (($partes[0] ?? '') === 'v1') {
    array_shift($partes); // Soporta /api/v1/... además de /api/index.php/v1/...
}
$recurso = $partes[0] ?? '';
$idProvisto = array_key_exists(1, $partes);
$idInvalido = $idProvisto && ($partes[1] === '' || !ctype_digit($partes[1]));
$id      = $idProvisto && !$idInvalido ? (int) $partes[1] : null;

try {
    $pdo  = Database::get();
    $auth = Auth::usuarioApi();
    switch ($recurso) {

        case 'auth':
            if ($metodo !== 'POST') responder(405, ['error' => 'Método no permitido.']);
            $d = entrada();
            $email = is_string($d['email'] ?? null) ? $d['email'] : '';
            $password = is_string($d['password'] ?? null) ? $d['password'] : '';
            $st = $pdo->prepare('SELECT id, password_hash, activo, email_confirmado FROM usuarios WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();
            if (!$u || !password_verify($password, $u['password_hash'])) {
                responder(401, ['error' => 'Credenciales inválidas.']);
            }
            if (!$u['activo'] || !$u['email_confirmado']) {
                responder(403, ['error' => 'Cuenta inactiva o sin confirmar.']);
            }
            $token = bin2hex(random_bytes(24));
            $pdo->prepare(
                'INSERT INTO api_tokens (usuario_id, token_hash, expira_en)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 12 HOUR))'
            )->execute([$u['id'], hash('sha256', $token)]);
            responder(201, ['token' => $token, 'expira_en_horas' => 12]);

        case 'profesionales':
            if ($idInvalido) responder(404, ['error' => 'Profesional no encontrado.']);

            if ($metodo === 'GET' && $id === null) {
                $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
                $categoriaRaw = $_GET['categoria'] ?? 0;
                $categoria = is_string($categoriaRaw) || is_int($categoriaRaw) ? (int) $categoriaRaw : 0;
                $sql = 'SELECT p.id, u.nombre, c.nombre AS categoria, p.nivel, p.zona, COALESCE((SELECT MIN(s.precio) FROM servicios s WHERE s.profesional_id = p.id AND s.activo = 1), 0.00) AS tarifa_desde
                          FROM profesionales p
                          JOIN usuarios u   ON u.id = p.usuario_id
                          JOIN categorias c ON c.id = p.categoria_id
                         WHERE p.estado = \'publicado\' AND u.activo = 1 AND u.email_confirmado = 1
                           AND p.categoria_id IS NOT NULL AND c.activa = 1';
                $params = [];
                if ($q !== '') {
                    $sql .= ' AND (u.nombre LIKE ? OR c.nombre LIKE ? OR p.zona LIKE ?)';
                    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
                }
                if ($categoria > 0) {
                    $sql .= ' AND p.categoria_id = ?';
                    $params[] = $categoria;
                }
                $sql .= ' ORDER BY p.nivel DESC, p.id DESC LIMIT 100';
                $st = $pdo->prepare($sql);
                $st->execute($params);
                responder(200, ['data' => $st->fetchAll()]);
            }

            if ($metodo === 'GET' && $id !== null) {
                $st = $pdo->prepare(
                    'SELECT p.id, u.nombre, c.nombre AS categoria, p.nivel, p.zona, p.descripcion,
                            COALESCE((SELECT MIN(s.precio) FROM servicios s WHERE s.profesional_id = p.id AND s.activo = 1), 0.00) AS tarifa_desde, p.estado
                       FROM profesionales p
                       JOIN usuarios u   ON u.id = p.usuario_id
                       JOIN categorias c ON c.id = p.categoria_id
                      WHERE p.id = ? AND p.estado = \'publicado\'
                        AND u.activo = 1 AND u.email_confirmado = 1
                        AND p.categoria_id IS NOT NULL AND c.activa = 1'
                );
                $st->execute([$id]);
                $p = $st->fetch();
                if (!$p) responder(404, ['error' => 'Profesional no encontrado.']);
                $sv = $pdo->prepare('SELECT id, titulo, precio, activo FROM servicios WHERE profesional_id = ? AND activo = 1');
                $sv->execute([$id]);
                $p['servicios'] = $sv->fetchAll();
                responder(200, ['data' => $p]);
            }
            responder(405, ['error' => 'Método no permitido.']);

        case 'solicitudes':
            if (!$auth) responder(401, ['error' => 'Token requerido.']);
            if ($idInvalido) responder(404, ['error' => 'Solicitud no encontrada.']);

            if ($metodo === 'GET' && $id === null) {
                $sql = 'SELECT s.id, s.estado, s.descripcion, s.creado_en, p.id AS profesional_id
                          FROM solicitudes s
                          JOIN profesionales p ON p.id = s.profesional_id';
                $params = [];
                if ($auth['rol'] === 'vecino') {
                    $sql .= ' WHERE s.usuario_id = ?';
                    $params[] = $auth['id'];
                } elseif ($auth['rol'] === 'profesional') {
                    $sql .= ' WHERE p.usuario_id = ?';
                    $params[] = $auth['id'];
                }
                $sql .= ' ORDER BY s.creado_en DESC LIMIT 100';
                $st = $pdo->prepare($sql);
                $st->execute($params);
                responder(200, ['data' => $st->fetchAll()]);
            }

            if ($metodo === 'GET' && $id !== null) {
                $st = $pdo->prepare(
                    'SELECT s.*, p.usuario_id AS prof_usuario FROM solicitudes s
                       JOIN profesionales p ON p.id = s.profesional_id WHERE s.id = ?'
                );
                $st->execute([$id]);
                $s = $st->fetch();
                if (!$s) responder(404, ['error' => 'Solicitud no encontrada.']);
                $propio = (int) $s['usuario_id'] === (int) $auth['id']
                       || (int) $s['prof_usuario'] === (int) $auth['id'];
                if (!$propio && $auth['rol'] !== 'admin') responder(403, ['error' => 'Sin permisos.']);
                unset($s['prof_usuario']);
                responder(200, ['data' => $s]);
            }

            if ($metodo === 'POST') {
                if ($auth['rol'] !== 'vecino') responder(403, ['error' => 'Solo un vecino puede crear solicitudes.']);
                $d = entrada();

                $profesionalIdRaw = $d['profesional_id'] ?? '';
                $profesionalIdValido = (is_int($profesionalIdRaw) && $profesionalIdRaw > 0)
                    || (is_string($profesionalIdRaw) && ctype_digit($profesionalIdRaw) && (int) $profesionalIdRaw > 0);
                $descripcion = is_string($d['descripcion'] ?? null) ? trim($d['descripcion']) : '';

                $errores = [];
                if (!$profesionalIdValido) {
                    $errores['profesional_id'] = 'Este campo es obligatorio.';
                }
                if ($descripcion === '') {
                    $errores['descripcion'] = 'Este campo es obligatorio.';
                } elseif (mb_strlen($descripcion) < 20) {
                    $errores['descripcion'] = 'Debe tener al menos 20 caracteres.';
                }
                if ($errores) responder(422, ['errores' => $errores]);

                $profesionalId = (int) $profesionalIdRaw;
                $st = $pdo->prepare(
                    'SELECT p.id
                       FROM profesionales p
                       JOIN usuarios u   ON u.id = p.usuario_id
                       JOIN categorias c ON c.id = p.categoria_id
                      WHERE p.id = ? AND p.estado = \'publicado\'
                        AND p.acepta_solicitudes = 1
                        AND u.activo = 1 AND u.email_confirmado = 1
                        AND p.categoria_id IS NOT NULL AND c.activa = 1'
                );
                $st->execute([$profesionalId]);
                if (!$st->fetch()) responder(422, ['errores' => ['profesional_id' => 'Profesional no disponible.']]);

                $pdo->prepare(
                    'INSERT INTO solicitudes (usuario_id, profesional_id, descripcion, estado)
                     VALUES (?, ?, ?, ?)'
                )->execute([$auth['id'], $profesionalId, $descripcion, 'pendiente']);

                responder(201, ['data' => ['id' => (int) $pdo->lastInsertId(), 'estado' => 'pendiente']]);
            }

            if ($metodo === 'PATCH' && $id !== null) {
                $d = entrada();
                $estado = is_string($d['estado'] ?? null) ? $d['estado'] : '';
                $validos = ['aceptada','completada','cancelada'];
                if (!in_array($estado, $validos, true)) {
                    responder(422, ['errores' => ['estado' => 'Estado no válido.']]);
                }

                $montoAcordado = null;
                if ($estado === 'aceptada') {
                    $montoRaw = $d['monto_acordado'] ?? null;
                    $montoValido = false;
                    if (is_int($montoRaw) || is_float($montoRaw)) {
                        $montoAcordado = (float) $montoRaw;
                        $montoValido = is_finite($montoAcordado)
                            && round($montoAcordado, 2) === $montoAcordado;
                    } elseif (is_string($montoRaw)) {
                        $montoStr = trim($montoRaw);
                        if (preg_match('/^\d+(\.\d{1,2})?$/', $montoStr)) {
                            $montoAcordado = round((float) $montoStr, 2);
                            $montoValido = true;
                        }
                    }
                    if (!$montoValido || $montoAcordado === null
                        || $montoAcordado < 0.01 || $montoAcordado > 100000) {
                        responder(422, ['errores' => [
                            'monto_acordado' => 'Indica un monto numérico entre 0.01 y 100000 con máximo 2 decimales.',
                        ]]);
                    }
                }

                $st = $pdo->prepare(
                    'SELECT s.usuario_id, s.estado, p.usuario_id AS prof_usuario FROM solicitudes s
                       JOIN profesionales p ON p.id = s.profesional_id WHERE s.id = ?'
                );
                $st->execute([$id]);
                $s = $st->fetch();
                if (!$s) responder(404, ['error' => 'Solicitud no encontrada.']);

                $esVecino = (int) $s['usuario_id'] === (int) $auth['id'];
                $esProf   = (int) $s['prof_usuario'] === (int) $auth['id'];
                $estadoActual = $s['estado'];
                // "completada" solo la fija la liberación del pago (o un admin);
                // el profesional no puede saltarse el cobro marcándola.
                $permitido = ($esProf && (
                                  ($estado === 'aceptada' && $estadoActual === 'pendiente')
                               || ($estado === 'cancelada' && $estadoActual === 'pendiente')))
                          || ($esVecino && $estado === 'cancelada'
                              && in_array($estadoActual, ['pendiente', 'aceptada'], true))
                          || $auth['rol'] === 'admin';
                if (!$permitido) responder(403, ['error' => 'Sin permisos para ese cambio.']);

                if ($estado === 'cancelada') {
                    Pago::cancelarSolicitud($id, 'Solicitud #' . $id . ' cancelada', $auth['rol'] === 'admin');
                } elseif ($estado === 'aceptada') {
                    $pdo->prepare('UPDATE solicitudes SET estado = ?, monto_acordado = ? WHERE id = ?')
                        ->execute(['aceptada', $montoAcordado, $id]);
                } else {
                    $pdo->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?')->execute([$estado, $id]);
                }
                responder(200, ['data' => ['id' => $id, 'estado' => $estado]]);
            }

            if ($metodo === 'DELETE' && $id !== null) {
                $st = $pdo->prepare('SELECT usuario_id, estado FROM solicitudes WHERE id = ?');
                $st->execute([$id]);
                $s = $st->fetch();
                if (!$s) responder(404, ['error' => 'Solicitud no encontrada.']);
                if ((int) $s['usuario_id'] !== (int) $auth['id'] && $auth['rol'] !== 'admin') {
                    responder(403, ['error' => 'Sin permisos.']);
                }
                if ($s['estado'] === 'completada') {
                    responder(409, ['error' => 'Una solicitud completada no se puede cancelar.']);
                }
                Pago::cancelarSolicitud($id, 'Solicitud #' . $id . ' cancelada');
                responder(200, ['data' => ['id' => $id, 'estado' => 'cancelada']]);
            }
            responder(405, ['error' => 'Método no permitido.']);

        default:
            responder(404, ['error' => 'Recurso no encontrado.']);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    responder(500, ['error' => 'Error interno del servidor.']);
}
