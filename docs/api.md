# API ServiBarrio v1

API en PHP que devuelve JSON y trabaja sobre las entidades `profesionales` y
`solicitudes`. El código está en `core/api/index.php` y el enrutado en
`core/api/.htaccess`.

- Base: `http://localhost/Directorio-de-Servicios-Verificados-del-Barrio/core/api/v1`
- Formato: JSON (`Content-Type: application/json; charset=utf-8`).
- Autenticación: `Authorization: Bearer <token>`.
- Token: 24 bytes aleatorios, se guarda como SHA-256 en `api_tokens` y expira a
  las 12 horas.
- Cuentas demo: `vecina@demo.pa`, `tecnico@demo.pa`, `admin@demo.pa`, todas con
  la contraseña `Demo1234`.

## Códigos de respuesta

| Código | Significado |
|---|---|
| 200 | Operación exitosa |
| 201 | Recurso creado (también al entregar el token) |
| 400 | JSON mal formado |
| 401 | Falta el token o es inválido/expirado |
| 403 | Autenticado sin permisos |
| 404 | Recurso inexistente |
| 405 | Método no permitido |
| 409 | Conflicto de estado (por ejemplo, pago retenido) |
| 422 | Datos inválidos; el cuerpo trae la clave `errores` |
| 500 | Error no controlado |

Las respuestas exitosas envuelven el recurso en `data`. Los errores generales
usan `error` y los de validación usan `errores`, un objeto campo → mensaje.

## Endpoints

| Método | Ruta | Autorización | Propósito |
|---|---|---|---|
| POST | `/auth` | Pública | Obtener un token |
| GET | `/profesionales` | Pública | Listar profesionales publicados |
| GET | `/profesionales/{id}` | Pública | Consultar un profesional y sus servicios |
| GET | `/solicitudes` | Token | Listar las solicitudes del usuario |
| GET | `/solicitudes/{id}` | Token y propiedad | Consultar una solicitud |
| POST | `/solicitudes` | Token de vecino | Crear una solicitud |
| PATCH | `/solicitudes/{id}` | Token y rol | Cambiar el estado |
| DELETE | `/solicitudes/{id}` | Token y propiedad | Cancelar (desactivación lógica) |

---

### POST /auth

Valida correo y contraseña de una cuenta activa y con el correo confirmado.

**Cuerpo**

| Campo | Tipo | Obligatorio |
|---|---|---|
| `email` | string | Sí |
| `password` | string | Sí |

```http
POST /core/api/v1/auth
Content-Type: application/json

{ "email": "vecina@demo.pa", "password": "Demo1234" }
```

**201 Created**

```json
{ "token": "6f1c0a9e8b7d4c2a1f3e5d7b9c0a2e4f5a6b7c8d", "expira_en_horas": 12 }
```

**Errores:** `401` credenciales inválidas; `403` cuenta inactiva o sin
confirmar; `400` JSON inválido; `405` método distinto de POST.

---

### GET /profesionales

Lista los profesionales en estado `publicado` cuya cuenta está activa y
confirmada. Ordena por nivel descendente y devuelve como máximo 100 registros.

**Parámetros de consulta**

| Parámetro | Tipo | Descripción |
|---|---|---|
| `q` | string | Texto libre sobre nombre, categoría o zona |
| `categoria` | int | Identificador de categoría |

```http
GET /core/api/v1/profesionales?q=electricidad&categoria=1
```

**200 OK**

```json
{
  "data": [
    {
      "id": 1,
      "nombre": "Carlos Beitia",
      "categoria": "Electricidad",
      "nivel": 3,
      "zona": "Arraiján, Veracruz y Burunga",
      "tarifa_desde": "35.00"
    }
  ]
}
```

**Errores:** `405` para métodos distintos de GET.

---

### GET /profesionales/{id}

Devuelve la ficha pública de un profesional publicado e incluye sus servicios
activos.

```http
GET /core/api/v1/profesionales/1
```

**200 OK**

```json
{
  "data": {
    "id": 1,
    "nombre": "Carlos Beitia",
    "categoria": "Electricidad",
    "nivel": 3,
    "zona": "Arraiján, Veracruz y Burunga",
    "descripcion": "Instalaciones y reparaciones eléctricas...",
    "tarifa_desde": "35.00",
    "estado": "publicado",
    "servicios": [
      { "id": 1, "titulo": "Instalación de tomacorrientes", "precio": "45.00", "activo": 1 }
    ]
  }
}
```

**Errores:** `404` si no existe o no está publicado.

---

### GET /solicitudes

Lista las solicitudes del usuario autenticado. El vecino ve las que creó y el
profesional las que recibió; el administrador ve todas. Máximo 100, de la más
reciente a la más antigua.

```http
GET /core/api/v1/solicitudes
Authorization: Bearer <token>
```

**200 OK**

```json
{
  "data": [
    { "id": 7, "estado": "pendiente", "descripcion": "Revisar una fuga bajo el lavamanos.", "creado_en": "2026-12-06 18:20:00", "profesional_id": 1 }
  ]
}
```

**Errores:** `401` sin token o con token vencido.

---

### GET /solicitudes/{id}

Devuelve la solicitud completa. Solo el vecino dueño, el profesional asignado o
un administrador pueden consultarla.

```http
GET /core/api/v1/solicitudes/7
Authorization: Bearer <token>
```

**200 OK**

```json
{
  "data": {
    "id": 7,
    "usuario_id": 1,
    "profesional_id": 1,
    "descripcion": "Revisar una fuga bajo el lavamanos.",
    "estado": "aceptada",
    "monto_acordado": "40.00",
    "creado_en": "2026-12-06 18:20:00"
  }
}
```

**Errores:** `401` sin token; `403` sin permiso sobre el recurso; `404` si no
existe.

---

### POST /solicitudes

Crea una solicitud en estado `pendiente`. Solo un vecino puede crearla y el
profesional debe estar publicado, aceptar solicitudes, con cuenta activa y
correo confirmado.

**Cuerpo**

| Campo | Tipo | Obligatorio | Regla |
|---|---|---|---|
| `profesional_id` | int | Sí | Debe existir y estar disponible |
| `descripcion` | string | Sí | Mínimo 20 caracteres |

```http
POST /core/api/v1/solicitudes
Authorization: Bearer <token de vecino>
Content-Type: application/json

{ "profesional_id": 1, "descripcion": "Necesito reparar una fuga bajo el lavamanos." }
```

**201 Created**

```json
{ "data": { "id": 8, "estado": "pendiente" } }
```

**Errores:** `422` con `errores` por campo; `403` si quien llama no es vecino.

---

### PATCH /solicitudes/{id}

Cambia el estado de la solicitud. El profesional puede aceptar o cancelar una
solicitud pendiente; el vecino puede cancelar una pendiente o aceptada; el
administrador puede fijar cualquier estado válido.

**Cuerpo**

| Campo | Tipo | Valores |
|---|---|---|
| `estado` | string | `aceptada`, `completada`, `cancelada` |

```http
PATCH /core/api/v1/solicitudes/8
Authorization: Bearer <token>
Content-Type: application/json

{ "estado": "aceptada" }
```

**200 OK**

```json
{ "data": { "id": 8, "estado": "aceptada" } }
```

**Errores:** `403` sin permiso para ese cambio; `404` solicitud inexistente;
`409` si hay un pago retenido y se intenta cancelar; `422` estado no válido.

---

### DELETE /solicitudes/{id}

Cancela la solicitud. No borra la fila: cambia el estado a `cancelada` para
conservar el historial. Si existe una orden de pago pendiente, también la
cancela.

```http
DELETE /core/api/v1/solicitudes/8
Authorization: Bearer <token>
```

**200 OK**

```json
{ "data": { "id": 8, "estado": "cancelada" } }
```

**Errores:** `403` si no es el dueño ni un administrador; `404` si no existe;
`409` si la solicitud está completada o tiene un pago retenido.

---

## Ejemplo con curl

```bash
BASE="http://localhost/Directorio-de-Servicios-Verificados-del-Barrio/core/api/v1"

TOKEN=$(curl -s -X POST "$BASE/auth" \
  -H "Content-Type: application/json" \
  -d '{"email":"vecina@demo.pa","password":"Demo1234"}' \
  | python -c "import json,sys; print(json.load(sys.stdin)['token'])")

curl "$BASE/profesionales?q=electricidad"

curl -X POST "$BASE/solicitudes" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"profesional_id":1,"descripcion":"Necesito reparar una fuga bajo el lavamanos."}'
```
