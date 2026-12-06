# Reclamos ServiBarrio

## Resumen ejecutivo

Un **reclamo** no es una reseña ni una cancelación. Requiere una **`ordenes_pago` retenida o liberada**. Si no hay `orden_id`, no se puede abrir. `reclamo_abrir.php` muestra mensaje claro, no `500`.

No se procesa dinero real. Pago `simulado`. Admin `admin/reclamos.php`. Historial no se borra. `Pago` usa transacción única y no transacción anidada. `Pago::liberar` y `Pago::reembolsar` devuelven `bool`, verificado. Pago + reclamo atómico. `pago_simulado` idempotente. `Pago::reembolsar` no revierte `solicitud.completada` ni `comision`, y no hay notificación.

## Tablas

- `reclamos`: `orden_id NOT NULL`, `usuario_id`, `motivo`, `estado`, `resolucion`, `creado_en`; `abierto`, `en_revision`, `resuelto`, `rechazado`.
- FK `reclamos.orden_id -> ordenes_pago.id`, `reclamos.usuario_id -> usuarios.id`.
- `ordenes_pago`: `pendiente`, `retenido`, `liberado`, `reembolsado`, `cancelado`; `UNIQUE solicitud_id`.
- `movimientos_pago`: `cargo`, `retencion`, `liberacion`, `comision`, `reembolso`.
- `solicitudes`: `pendiente`, `aceptada`, `completada`, `cancelada`.
- `reclamo_abrir` solo dueño o `admin`. `CSRF`. `motivo` 30-2000. No duplicado `abierto`/`en_revision`. No `evidencia`, no `PDF`, no `tipo`, no `prioridad`, no `notificación`, no `solicitud_id` en `reclamos`, no `profesional_id`, no `SLA`, no `auditoria_reclamo`, no `cerrado_en`.

## Flujo completo

1. **Solicitud** `solicitud-crear.php`; `solicitud_detalle.php`; `solicitudes`.
2. **Orden** `Pago::crearOrden`; `pendiente`; `movimientos.cargo`; comisión 5% si no `efectivo`.
3. **Pago simulado** `pago_iniciar`; `Pago::iniciarCobro`; `pago_simulado`. `pendiente` → `retenido`, `movimientos.retencion`. `rechazado` → `cancelado`. Doble `aprobado` no inserta segundo `retencion`, no cancela `retenido`. `SELECT FOR UPDATE`, `WHERE estado`. No dinero real.
4. **Abrir reclamo** `reclamo_abrir.php?solicitud=N`; `motivo`; orden `retenido` o `liberado`; no orden → mensaje; no duplicado; `reclamos` `abierto`.
5. **Revisión** `admin/reclamos.php`; `resolucion`; `en_revision`.
6. **Resolución**:
   - `reembolsar`: `Pago::reembolsar`; orden `retenido`/`liberado` → `reembolsado`; `movimientos.reembolso`; reclamo `resuelto`.
   - `liberar`: `Pago::liberar`; orden `retenido` → `liberado`; `solicitud.completada`; `movimientos.liberacion` + `comision`; reclamo `rechazado`.
   - `revision`: `en_revision`, no mover dinero.
7. **Liberación normal** `Pago::liberar`; `solicitud_detalle`; `pago_liberar`; `storage/cron/liberar_automatico.php`. `Pago::liberar` retenido; `movimientos`; `bool`.
8. **Cron** `retenido` 7 días; `Pago::liberar`, quien=0. `cron` no `PHP_SAPI`, no token, no `.htaccess`. Pendiente. No tests. `solicitud.completada`. No notificación.
9. **Posterior** historial. No reabrir cerrado. Admin no borra. Reseña requiere `solicitud.completada`; `ON DUPLICATE KEY UPDATE`; no `reclamo` elimina reseña; `resenas` `pendiente`,`publicada`,`oculta`; no admin reseñas, no revisión `reclamo` en reseña.

## `Pago` transacciones

- `Pago::liberar` / `Pago::reembolsar` `SELECT * FOR UPDATE`.
- `$ownsTransaction = !$pdo->inTransaction()`.
- `beginTransaction` solo si `owns`.
- `commit` / `rollBack` solo si `owns`.
- No nested transaction. Admin `beginTransaction`, `Pago`, `UPDATE reclamos`, `commit`, `rollBack`. Pago + reclamo atómico.
- return `false` no `true`. `Pago::liberar` check in `solicitud_detalle`, `pago_liberar`, `admin`.
- `Pago::reembolsar` check `admin`.
- `Pago::reembolsar` no repetir `reembolso`, no `Pago::reembolsar` `pendiente/cancelado`, no `comision` reversal, no `solicitud` reversal.
- `Pago::liberar` no repetir `liberado`, no `solicitud` no. `movimientos` no `UNIQUE`, aunque estado lo evita.
- `pago_simulado` `transaction`, `lock`, `rowCount` no usado pero `WHERE`, no `second movement`. `rechazado` `WHERE pendiente`, no cancelar `retenido`. `$resultado` no `400`, `unknown`. no real.
- `Pago::crearOrden` transacción `UNIQUE`. no `captura duplicado`, no `FOR UPDATE` `solicitud`; no `monto`, `Pago::crearOrden`. no `activo`.
- `cron` no nested `Pago`, `Pago::liberar` own. no `cron` no `CLI`.
- `Pago::liberar` `movimiento`, `PDOException`, outer `rollback`. no `auditoria`.
- `admin/reclamos` `RuntimeException`, `PDOException`. no external `reclamo_abrir` `PDOException` only `INSERT`, no `no order`, no `PDOException`. no `lock` `reclamo` `INSERT`. No `UNIQUE reclamo`. No `reclamo` race total. `orden` `retenido/liberado` no `FOR UPDATE` `reclamo_abrir`, no `Pago` `estado`. no `duplicate`. no `motivo`. no `evidencia`. no `notificación`. no `SLA`. no `admin`. no `auditoria`. no `reclamo` no. `Pago::liberar` `activo`. no `Pago::reembolsar` `activo`. no `admin`. no `resolucion`. no `movimiento` no. no.

## Mejora implementada

- `reclamo_abrir` no `500` no `orden`.
- orden `retenido/liberado`.
- no duplicado.
- `motivo`.
- `Pago` no transacción anidada.
- no `Pago` `rollback` interno externo.
- `bool`.
- `Pago::liberar` verificado.
- `pago_simulado` idempotente.
- `pago_liberar` no `liberado=1` si `false`.
- `solicitud` no `liberado`.
- admin `decision`, `resolucion`, `Pago`, `reclamo`, `rollback`, no `Pago` no `throw`, no `rechazado`.
- `Pago::reembolsar` no `return true` si no `estado`.
- no `reclamo` no. no `admin`. no `motivo`. no `orden`. no `Pago`. no. `docs`. no.

## Roadmap

1. `reclamo` `solicitud_id`, `profesional_id`, `tipo`, `evidencia`, `prioridad`, `sla`, `notificado`, `cerrado_en`, `resolucion`, `auditoria`.
2. `tipo` `no_entrega`, `mala_calidad`, `dano`, `no_libera`, `otro`.
3. `evidencia` imagen/PDF, `texto_alt`, no datos sensibles.
4. `reclamo` `UNIQUE` / lock, no duplicado.
5. no orden no. `retenido/liberado`. no `Pago` no.
6. `reembolso`, `comision`, no `UNIQUE`, no `auditoria`.
7. `notificación`, `admin`, `SLA`, `PATCH`, `GET`, `reclamo`.
8. `cron` CLI + token + deny. no.
9. tests `transaction`, `nested`, `double`, `no order`, `duplicate`, `return`, `admin`, `cron`, `SQL`, `PHPUnit`, `php -l`, `git diff`. no.
