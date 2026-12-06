<?php
//ejecutar una vez al día
declare(strict_types=1);
<<<<<<< HEAD
<<<<<<< HEAD

// Solo se puede ejecutar desde la línea de comandos, nunca desde el navegador.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Pago.php';

$pdo = Database::get();
$vencidas = $pdo->query(
<<<<<<< HEAD
<<<<<<< HEAD
    "SELECT o.id FROM ordenes_pago o
       JOIN solicitudes s ON s.id = o.solicitud_id
      WHERE o.estado = 'retenido'
        AND s.estado <> 'cancelada'
        AND o.retenido_en <= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM reclamos r
             WHERE r.orden_id = o.id
               AND r.estado IN ('abierto', 'en_revision')
        )"
=======
    'SELECT id FROM ordenes_pago
      WHERE estado = \'retenido\'
        AND retenido_en <= DATE_SUB(NOW(), INTERVAL 7 DAY)'
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
=======
    'SELECT id FROM ordenes_pago
      WHERE estado = \'retenido\'
        AND retenido_en <= DATE_SUB(NOW(), INTERVAL 7 DAY)'
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
)->fetchAll();

foreach ($vencidas as $o) {
    Pago::liberar((int) $o['id'], 0); // 0 = liberación automática
    echo "Liberada orden {$o['id']}\n";
}
