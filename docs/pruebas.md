# Pruebas manuales de ServiBarrio

Las pruebas se ejecutaron en XAMPP (PHP 8.2.12, MariaDB 10.4) sobre una base
creada desde `database/servibarrio.sql`, con las cuentas demo `vecina@demo.pa`,
`tecnico@demo.pa` y `admin@demo.pa` (contraseña `Demo1234`). Cada cambio se
revisó antes con `php -l`.

| # | Caso | Pasos | Resultado esperado | Resultado obtenido | Evidencia |
|---|---|---|---|---|---|
| 1 | Registro con dominio no permitido | Abrir `app/auth/registro.php`, completar los datos con `prueba@yahoo.com` y enviar | Rechazo con el aviso de dominios aceptados; no se crea la cuenta | Rechazo con el listado de dominios; la fila no se insertó | `docs/capturas/c01-registro-error.png` |
| 2 | Registro con contraseña corta | Enviar el formulario con `abc` como contraseña | Error de longitud mínima (8 caracteres) | Mensaje «Mínimo 8 caracteres» junto al campo | `docs/capturas/c01-registro-error.png` |
| 3 | Teléfono con espacios | Registrarse con `+507 6123 4567` | Se guarda normalizado como `6123-4567` | Guardado como `6123-4567` en `usuarios.telefono` | Consulta `SELECT telefono FROM usuarios` |
| 4 | Bloqueo por intentos fallidos | Fallar el inicio de sesión seis veces con la misma cuenta | Bloqueo de 15 minutos con mensaje genérico | Bloqueo activo; el mensaje no revela si el correo existe | `SELECT * FROM intentos_login` |
| 5 | Ascenso con un PDF | Entrar como técnico, abrir `app/solicitudes/ascenso_solicitar.php`, elegir un nivel mayor, escribir la justificación y adjuntar un PDF | Solicitud pendiente, fila en `ascensos_archivos` y archivo en `storage/uploads/ascensos` | Solicitud creada con su archivo y su registro | `docs/capturas/c04-ascenso.png` |
| 6 | Descarga del documento por terceros | Pedir `app/solicitudes/descargar_ascenso.php?id=...` como dueño, como admin y como otro usuario | 200 para el dueño y el admin, 404 para el tercero | Dueño y admin descargan; el tercero recibe 404 | Revisión en el navegador y en el registro del servidor |
| 7 | Rechazo sin motivo | En el detalle del ascenso, pulsar «Rechazar» sin escribir el motivo | Se bloquea y la solicitud sigue pendiente | Aviso «Explica el motivo del rechazo (al menos 10 caracteres)»; estado pendiente | `docs/capturas/c05-admin-ascenso.png` |
| 8 | Rechazo con motivo | Repetir el rechazo escribiendo el motivo | Se guarda el ascenso como rechazado y el técnico ve el motivo | Estado `rechazado` y motivo visible en el historial | `docs/capturas/c05-admin-ascenso.png` |
| 9 | Aprobación de un ascenso | Aprobar un ascenso pendiente desde el detalle | El nivel del profesional sube al solicitado | Nivel actualizado y fila en `auditoria_cuenta` | `docs/capturas/c05-admin-ascenso.png` |
| 10 | Segunda aprobación del mismo ascenso | Volver a abrir el ascenso ya aprobado e intentar aprobarlo | Se bloquea porque el nivel ya cambió | Botón deshabilitado y aviso de estado | `docs/capturas/c05-admin-ascenso.png` |
| 11 | PDF válido y ZIP en el mismo envío | Adjuntar un PDF y un `.zip` en el formulario de ascenso | No se guarda nada y no quedan archivos huérfanos | Error de tipo de archivo, rollback y carpeta limpia | `docs/capturas/c04-ascenso.png` |
| 12 | Liberar un pago con reclamo abierto | Abrir un reclamo sobre una orden retenida y pulsar «Liberar pago» | La liberación se bloquea y la orden sigue retenida | Aviso de reclamo abierto; la orden no cambia | `docs/capturas/c03-solicitud-retenida.png` |
| 13 | Cancelar por API una solicitud con pago retenido | `DELETE /core/api/v1/solicitudes/{id}` con el token del vecino | Respuesta 409 con el motivo | `409` y mensaje «La solicitud tiene un pago retenido...» | `docs/capturas/c08-api-409.txt` |
| 14 | Portada e inicio de sesión a 390 px | Abrir la portada y el login con la ventana a 390 px de ancho | Sin desplazamiento horizontal y menú usable | Sin scroll horizontal (`scrollWidth` = 375 = ancho visible); menú y botones accesibles | `docs/capturas/c07-movil.png` |

## Pruebas de la API

| # | Caso | Resultado esperado | Obtenido |
|---|---|---|---|
| A1 | `POST /auth` con credenciales válidas | `201` con token y `expira_en_horas` | Correcto |
| A2 | `POST /auth` con contraseña incorrecta | `401` con `error` | Correcto |
| A3 | `GET /profesionales` sin token | `200` con la lista pública | Correcto |
| A4 | `GET /solicitudes` sin token | `401` | Correcto |
| A5 | `POST /solicitudes` con descripción de 10 caracteres | `422` con `errores.descripcion` | Correcto |
| A6 | `GET /solicitudes/{id}` de otro usuario | `403` | Correcto |
| A7 | `DELETE /solicitudes/{id}` con pago retenido | `409` | Correcto |
| A8 | `PATCH /solicitudes/{id}` con estado inventado | `422` con `errores.estado` | Correcto |

## Limitaciones

- Las pruebas son manuales; no hay suite automatizada ni integración continua.
- La liberación automática de pagos depende de ejecutar
  `php storage/cron/liberar_automatico.php` desde la línea de comandos.
- El pago es simulado: no hay pasarela ni conciliación bancaria.
