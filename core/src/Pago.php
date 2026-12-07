<?php
declare(strict_types=1);

final class Pago
{
    public static function crearOrden(int $solicitudId, float $monto, string $metodo): array
    {
        $pdo = Database::get();
        $cfg = require __DIR__ . '/../../config/config.php';
        $tasaComision = (float) ($cfg['app']['comision'] ?? 0.05);
        $comision = $metodo === 'efectivo' ? 0.00 : round($monto * $tasaComision, 2);
        $ref = strtoupper(bin2hex(random_bytes(6)));

        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO ordenes_pago (solicitud_id, referencia, monto, comision, metodo, estado)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$solicitudId, $ref, $monto, $comision, $metodo, 'pendiente']);

            $id = (int) $pdo->lastInsertId();
            self::movimiento($id, 'cargo', $monto, 'Orden creada');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['id' => $id, 'referencia' => $ref, 'monto' => $monto,
                'comision' => $comision, 'metodo' => $metodo];
    }

    public static function iniciarCobro(int $ordenId): string
    {
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT * FROM ordenes_pago WHERE id = ?');
        $st->execute([$ordenId]);
        $o = $st->fetch();
        if (!$o) throw new RuntimeException('Orden inexistente.');
        if ($o['metodo'] === 'efectivo') {
            // En efectivo no hay cobro en línea: la orden queda retenida hasta
            // que el vecino confirme que el trabajo se realizó.
            $pdo->prepare(
                "UPDATE ordenes_pago SET estado = 'retenido', retenido_en = NOW()
                  WHERE id = ? AND estado = 'pendiente'"
            )->execute([$ordenId]);

            return Auth::baseUrl() . '/app/solicitudes/solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&pago=efectivo';
        }

        $pdo->prepare('UPDATE ordenes_pago SET pasarela = ?, pasarela_id = ? WHERE id = ?')
            ->execute(['sandbox', 'sbx_' . $o['referencia'], $ordenId]);

        return Auth::baseUrl() . '/app/pagos/pago_simulado.php?orden=' . urlencode($o['referencia']);
    }

    /** Indica si la orden tiene un reclamo que impide liberar el dinero. */
    public static function tieneReclamoAbierto(int $ordenId): bool
    {
        $st = Database::get()->prepare(
            'SELECT COUNT(*) FROM reclamos WHERE orden_id = ? AND estado IN (?, ?)'
        );
        $st->execute([$ordenId, 'abierto', 'en_revision']);
        return (int) $st->fetchColumn() > 0;
    }

    public static function liberar(int $ordenId, int $quienLibera): bool
    {
        $pdo = Database::get();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $st = $pdo->prepare('SELECT * FROM ordenes_pago WHERE id = ? FOR UPDATE');
            $st->execute([$ordenId]);
            $o = $st->fetch();
            if (!$o || $o['estado'] !== 'retenido') {
                if ($ownsTransaction) { $pdo->rollBack(); }
                return false;
            }

            // Con un reclamo en curso el dinero no se libera hasta resolverlo.
            $st = $pdo->prepare('SELECT COUNT(*) FROM reclamos WHERE orden_id = ? AND estado IN (?, ?)');
            $st->execute([$ordenId, 'abierto', 'en_revision']);
            if ((int) $st->fetchColumn() > 0) {
                if ($ownsTransaction) { $pdo->rollBack(); }
                return false;
            }

            $pdo->prepare('UPDATE ordenes_pago SET estado = ?, liberado_en = NOW() WHERE id = ?')
                ->execute(['liberado', $ordenId]);
            self::movimiento($ordenId, 'liberacion', (float) $o['monto'], 'Confirmado por usuario ' . $quienLibera);
            if ((float) $o['comision'] > 0) {
                self::movimiento($ordenId, 'comision', (float) $o['comision'], 'Comisión de plataforma');
            }
            $pdo->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?')
                ->execute(['completada', $o['solicitud_id']]);
            if ($ownsTransaction) {
                $pdo->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reembolsar(int $ordenId, string $motivo): bool
    {
        $pdo = Database::get();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $st = $pdo->prepare('SELECT * FROM ordenes_pago WHERE id = ? FOR UPDATE');
            $st->execute([$ordenId]);
            $o = $st->fetch();
            if (!$o || !in_array($o['estado'], ['retenido', 'liberado'], true)) {
                if ($ownsTransaction) { $pdo->rollBack(); }
                return false;
            }

            $pdo->prepare('UPDATE ordenes_pago SET estado = ? WHERE id = ?')->execute(['reembolsado', $ordenId]);
            self::movimiento($ordenId, 'reembolso', (float) $o['monto'], $motivo);
            if ($ownsTransaction) {
                $pdo->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function movimiento(int $ordenId, string $tipo, float $monto, string $nota): void
    {
        Database::get()->prepare(
            'INSERT INTO movimientos_pago (orden_id, tipo, monto, nota) VALUES (?, ?, ?, ?)'
        )->execute([$ordenId, $tipo, $monto, $nota]);
    }
}
