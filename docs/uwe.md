# Modelado con UWE

ServiBarrio se modeló con UWE (UML-based Web Engineering). Los cinco modelos se
construyeron de forma iterativa: primero los requisitos, después el contenido,
la navegación, la presentación y, al final, los procesos. Los diagramas
editables están en `docs/diagramas/` (`.drawio`) y las imágenes exportadas en
`.png`.

## Los cinco modelos

| Modelo | Pregunta que responde | Evidencia en el proyecto |
|---|---|---|
| Requisitos | Quién usa el sistema y para qué | `docs/diagramas/uwe-01-requisitos-casos-uso.png`, tabla de requisitos |
| Contenido | Qué información persiste y cómo se relaciona | `docs/diagramas/03-modelo-contenido-der.png`, `database/servibarrio.sql` |
| Navegación | Cómo se llega a esa información según el rol | `docs/diagramas/04-modelo-navegacion-uwe.png` |
| Presentación | Cómo se ve cada nodo y qué elementos tiene | `docs/diagramas/uwe-04-presentacion.png` |
| Procesos | Qué ocurre cuando el usuario ejecuta una acción | `docs/diagramas/uwe-02-actividad-solicitud.png` |

## Requisitos

Cuatro actores humanos (visitante, vecino, profesional, administrador) y un
actor de sistema (el proceso programado que libera pagos). Los casos de uso se
agrupan por actor y los de más reglas se describen con su flujo principal y su
resultado en la base de datos.

| Código | Caso de uso | Actor |
|---|---|---|
| CU-01 | Solicitar un servicio | Vecino |
| CU-02 | Atender una solicitud | Profesional |
| CU-03 | Pagar y confirmar | Vecino |
| CU-04 | Abrir un reclamo | Vecino y administrador |
| CU-05 | Solicitar ascenso | Profesional |
| CU-06 | Revisar ascensos | Administrador |
| CU-07 | Moderar reseñas | Administrador |

## Contenido

El dominio se agrupa en cinco bloques: cuentas y accesos, catálogo de servicios,
operación (solicitudes y pagos), confianza (reseñas, reclamos y ascensos) y
soporte (tokens, auditoría y cambios de contacto). Cada bloque se materializa
en tablas relacionadas por llave foránea. El diccionario completo está en el
informe, sección 6.6.

## Navegación

La navegación se organiza por rol y se comprueba en el servidor, no solo en el
menú:

- Público: portada, directorio, ficha del profesional, términos y privacidad.
- Vecino: `app/perfiles/mi-cuenta.php`, `mis-solicitudes.php`,
  `solicitud_detalle.php`, `pago_iniciar.php`, `pago_liberar.php`,
  `reclamo_abrir.php`.
- Profesional: `perfil_publicar.php`, `mis-servicios.php`, `portafolio.php`,
  `bandeja_solicitudes.php`, `ascenso_solicitar.php`.
- Administrador: `app/admin/` (usuarios, categorías, reseñas, reclamos,
  ascensos y detalle del ascenso).
- API: `core/api/v1/...`, sin interfaz, comparte el modelo de contenido.

## Presentación

Una hoja de estilos común (`resources/css/style.css`) con la paleta chocolate y
crema, tipografía del sistema y componentes reutilizables (navegación, pie,
avisos, tablas con desplazamiento y tarjetas). Las vistas se escriben en PHP y
el JavaScript se limita a la búsqueda, el menú y las animaciones de entrada.

## Procesos

El proceso principal es la solicitud: `pendiente → aceptada → completada` o
`cancelada`, con la orden de pago en `pendiente → retenido → liberado`. El
ascenso de nivel tiene su propio circuito: el técnico envía la solicitud con
documentos, el sistema valida y guarda en una transacción, y el administrador
aprueba o rechaza con motivo. Si la transacción falla, se revierte y no quedan
archivos huérfanos.

Los diagramas de actividad de solicitud, pago, reclamo y ascenso están en
`docs/diagramas/uwe-02*`.
