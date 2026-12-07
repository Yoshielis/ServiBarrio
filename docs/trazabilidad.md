# Matriz de trazabilidad

Cada requisito funcional se relaciona con su caso de uso, la pantalla o ruta que
lo atiende, el archivo donde se implementa y la prueba que lo respalda. Los
casos de uso están descritos en el informe (sección 3.5) y las pruebas en
`docs/pruebas.md`.

| RF | Requisito | Caso de uso | Pantalla o ruta | Implementación | Prueba |
|---|---|---|---|---|---|
| RF-01 | Registro con nombre, correo y contraseña, términos y mayoría de edad | — | `app/auth/registro.php` | `Validador::emailPermitido`, `password_hash` | 1, 2 |
| RF-02 | Confirmación del correo mediante enlace con token | — | `app/auth/confirmar.php` | `usuarios.token_confirmacion`, `email_confirmado` | Revisión manual |
| RF-03 | Inicio de sesión con bloqueo por intentos fallidos | — | `app/auth/login.php` | `Auth::login`, tabla `intentos_login` | 4 |
| RF-04 | Cambio de correo o teléfono con código de verificación | — | `app/auth/confirmar_contacto.php` | `cambios_contacto`, `Contacto` | Revisión manual |
| RF-05 | Búsqueda pública por texto y por categoría | — | `index.php` | `resources/js/buscar.js`, `LIKE` en PDO | 14 |
| RF-06 | Ficha pública con nivel, reseñas, servicios y portafolio | — | `app/perfiles/perfil_publico.php` | `profesionales`, `resenas`, `servicios`, `portafolio` | Revisión manual |
| RF-07 | Publicación y edición del perfil profesional | — | `app/perfiles/perfil_publicar.php` | `UPDATE profesionales` | Revisión manual |
| RF-08 | Gestión de servicios con precio y estado | — | `app/perfiles/mis-servicios.php` | `INSERT/UPDATE servicios` | Revisión manual |
| RF-09 | Portafolio con imagen y texto alternativo | — | `app/perfiles/portafolio.php` | `Imagen`, tabla `portafolio` | Revisión manual |
| RF-10 | Creación de solicitud con descripción, dirección, fecha y monto | CU-01 | `app/solicitudes/solicitud-crear.php` | `INSERT solicitudes` | Revisión manual |
| RF-11 | Bandeja de solicitudes con aceptación o rechazo | CU-02 | `app/solicitudes/bandeja_solicitudes.php` | `UPDATE solicitudes.estado` | Revisión manual |
| RF-12 | Detalle con las acciones permitidas según el estado | CU-02 | `app/solicitudes/solicitud_detalle.php` | `solicitud_detalle.php` | Revisión manual |
| RF-13 | Pago simulado con retención del monto | CU-03 | `app/pagos/pago_iniciar.php` | `Pago::iniciarCobro` | Revisión manual |
| RF-14 | Confirmación del trabajo y liberación del pago | CU-03 | `app/pagos/pago_liberar.php` | `Pago::liberar` | 12 |
| RF-15 | Apertura de reclamos sobre una orden de pago | CU-04 | `app/reclamos/reclamo_abrir.php` | `INSERT reclamos` | 12 |
| RF-16 | Reseña con calificación, comentario e imagen, sujeta a moderación | — | `app/solicitudes/solicitud_detalle.php` | `Imagen`, `INSERT resenas` | Revisión manual |
| RF-17 | Ascenso de nivel con justificación y documentos | CU-05 | `app/solicitudes/ascenso_solicitar.php` | `Adjunto::guardarVarios`, `INSERT ascensos` | 5, 11 |
| RF-18 | Revisión de ascensos con motivo obligatorio al rechazar | CU-06 | `app/admin/ascensos.php`, `app/admin/ascenso_detalle.php` | `UPDATE ascensos`, `auditoria_cuenta` | 7, 8, 9, 10 |
| RF-19 | Moderación de reseñas pendientes | CU-07 | `app/admin/resenas.php` | `UPDATE resenas.estado` | Revisión manual |
| RF-20 | Gestión de categorías jerárquicas | — | `app/admin/categorias.php` | `categorias.parent_id` | Revisión manual |
| RF-21 | Gestión de usuarios y de reclamos | CU-04 | `app/admin/usuarios.php`, `app/admin/reclamos.php` | `Pago::reembolsar`, `Pago::liberar` | Revisión manual |
| RF-22 | API REST con token para profesionales y solicitudes | — | `core/api/v1/...` | `core/api/index.php` | 13, A1–A8 |

## Lectura de la matriz

- Las pruebas 1 a 14 son los casos manuales de `docs/pruebas.md`; las A1 a A8
  cubren la API.
- «Revisión manual» significa que el requisito se comprobó en pantalla y en la
  base de datos, sin un caso numerado.
- La matriz también se lee al revés: cada prueba apunta a uno o más requisitos
  y cada corrección del informe indica el requisito que protege.
