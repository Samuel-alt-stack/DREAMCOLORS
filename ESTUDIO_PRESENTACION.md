# DreamColors — Guía completa para presentación oral

> Peluquería y estética con sistema de reservas online, gestión de servicios, horarios, bonos y promociones.

---

## ÍNDICE

1. [¿Qué es el proyecto?](#1-qué-es-el-proyecto)
2. [Arquitectura general](#2-arquitectura-general)
3. [Base de datos](#3-base-de-datos)
4. [Flujo de una petición (cómo funciona todo junto)](#4-flujo-de-una-petición)
5. [PHP — Backend detallado](#5-php--backend-detallado)
6. [JavaScript — Frontend detallado](#6-javascript--frontend-detallado)
7. [Seguridad implementada](#7-seguridad-implementada)
8. [Resumen rápido para la presentación oral](#8-resumen-rápido)

---

## 1. ¿Qué es el proyecto?

**DreamColors** es una aplicación web para una peluquería y centro de estética. Permite a los clientes:
- Ver los servicios disponibles (peluquería y estética)
- Ver promociones y bonos activos
- Registrarse, iniciar sesión y cerrar sesión
- Hacer reservas eligiendo servicio, fecha y hora
- Ver sus reservas activas

Y a los administradores:
- Gestionar servicios (crear, editar, borrar)
- Gestionar horarios de apertura por día de la semana
- Ver todas las reservas en un calendario visual (FullCalendar)
- Confirmar, cancelar o reprogramar reservas

---

## 2. Arquitectura general
```
NAVEGADOR (HTML + CSS + JS)
        |
        |  fetch() → JSON
        ↓
SERVIDOR PHP (Apache/XAMPP)
        |
        ↓
BASE DE DATOS MySQL (dreamcolors)
```

El proyecto **no usa ningún framework**: PHP puro como API REST, JavaScript vanilla en el frontend, y MySQL como base de datos.

### Páginas HTML públicas
| Página | Propósito |
|--------|-----------|
| `index.html` | Inicio — vídeo hero, menú dinámico, modal login/registro |
| `peluqueria.html` | Listado de servicios de peluquería |
| `estetica.html` | Listado de servicios de estética |
| `reservar.html` | Sistema completo de reservas |
| `promociones.html` | Promociones activas |
| `bonos.html` | Bonos disponibles |
| `login.html` | Página de login independiente |
| `registro.html` | Página de registro independiente |
| `formulario.html` | Formulario de contacto |

### Páginas HTML de administración
| Página | Propósito |
|--------|-----------|
| `backoffice.html` | Panel admin: gestión de servicios y horarios |
| `admin-calendario.html` | Calendario visual de reservas con FullCalendar |

---

## 3. Base de datos

### Tablas y estructura

#### `usuarios`
Almacena todos los usuarios registrados.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT PK | Identificador único |
| `nombre` | VARCHAR(255) | Nombre |
| `apellido` | VARCHAR(255) | Apellido |
| `email` | VARCHAR(255) UNIQUE | Email (login) |
| `password` | VARCHAR(255) | Hash bcrypt |
| `telefono` | VARCHAR(20) | Teléfono |
| `rol` | ENUM('cliente','admin') | Rol del usuario |
| `penalizaciones` | INT | (reservado para uso futuro) |

> La contraseña **nunca se guarda en texto plano**, siempre con `password_hash()`.

---

#### `tipo_servicios`
Categorías de servicios (tabla de lookup).

| id | categoria |
|----|-----------|
| 1 | peluqueria |
| 2 | estetica |

---

#### `servicios`
Cada servicio que ofrece el salón.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT PK | Identificador |
| `nombre` | VARCHAR(255) | Nombre del servicio |
| `descripcion` | TEXT | Descripción |
| `precio` | DECIMAL(6,2) | Precio en euros |
| `duracion_minutos` | INT | Duración del servicio |
| `tipoServicio` | INT FK→tipo_servicios | Categoría |
| `reservas` | INT | Contador de reservas |

Ejemplos: "Peinado corto" (45 min, 15€), "Balayage y peinar" (240 min, 90€), "Manicura semipermanente" (60 min, 15€).

---

#### `horarios`
Horarios de apertura del salón por día de la semana.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT PK | Identificador |
| `dia_semana` | ENUM | Lunes a Sábado |
| `horario_inicio` | TIME | Hora de apertura |
| `horario_fin` | TIME | Hora de cierre |

> Si un día no está en esta tabla, el salón está cerrado ese día y **no se pueden hacer reservas**.

---

#### `reservas`
Cada reserva que hace un cliente.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT PK | Identificador |
| `usuario_id` | INT FK→usuarios | Quién reserva |
| `servicio_id` | INT FK→servicios | Qué servicio |
| `fecha_hora` | DATETIME | Cuándo |
| `estado` | ENUM('pendiente','confirmada','cancelada') | Estado |

---

#### `promociones`
Promociones temporales activas.

| Campo | Descripción |
|-------|-------------|
| `titulo` | Nombre de la promoción |
| `descripcion` | Descripción |
| `fecha_inicio`/`fecha_fin` | Vigencia |
| `precio_promocion` | Precio especial |
| `activa` | 1=visible, 0=oculta |

---

#### `bonos`
Packs de servicios (bono de 4 peinados, bono color+peinados, etc.).

| Campo | Descripción |
|-------|-------------|
| `titulo` | Nombre del bono |
| `tipo_bono` | ENUM('estetica','peluqueria') |
| `precio` | Precio del bono |
| `activa` | 1=visible |

---

### Relaciones entre tablas

```
usuarios (1) ──────── (N) reservas
                            |
servicios (1) ──────── (N) reservas
    |
tipo_servicios (1) ── (N) servicios
```

---

## 4. Flujo de una petición

### Ejemplo: Cliente hace una reserva

```
1. reservar.html carga
       ↓
2. reservas.js llama fetch("php/sesion.php")
       → PHP devuelve si hay sesión activa
       ↓
3. reservas.js llama fetch("php/obtener_servicios.php")
       → PHP consulta BD y devuelve JSON con todos los servicios
       ↓
4. Cliente elige servicio + fecha
       ↓
5. reservas.js llama fetch("php/reservas_disponibilidad.php?servicio_id=X&fecha=YYYY-MM-DD")
       → PHP calcula huecos libres con la duración del servicio
       → Devuelve array de slots [{hora, fecha_hora}, ...]
       ↓
6. Cliente elige hora y pulsa "Confirmar reserva"
       ↓
7. reservas.js llama fetch("php/crear_reserva.php", POST)
       → PHP valida sesión, valida fecha futura, valida solapamiento
       → Inserta en tabla reservas con estado='pendiente'
       → Devuelve JSON con datos de la reserva creada
       ↓
8. reservas.js muestra confirmación y recarga "mis reservas"
```

---

## 5. PHP — Backend detallado

### 5.1 Infraestructura base

#### `php/conexion.php`
**Propósito**: Crear la conexión a la base de datos.

```php
$con = new mysqli('localhost', 'root', '', 'dreamcolors');
$con->set_charset('utf8mb4');
```
- Usada por **todos** los demás ficheros PHP con `require`.
- Si falla la conexión devuelve HTTP 500 + JSON de error.

---

#### `php/sesion.php`
**Propósito**: Comprobar si hay sesión activa.

- Llama a `session_start()` y lee `$_SESSION['usuario']`.
- Devuelve JSON: `{ autenticado: true/false, usuario: {...} }`.
- Llamado al cargar **cualquier página** para actualizar la UI (mostrar nombre de usuario, menú admin, etc.).

---

#### `php/admin_auth.php`
**Propósito**: Middleware de protección para rutas de admin.

```php
function requireAdminJson(): void {
    // Comprueba $_SESSION['usuario']['rol'] === 'admin'
    // Si no, devuelve HTTP 403 + JSON 'No autorizado'
}
```
- Todos los endpoints de `/admin/` llaman a `requireAdminJson()` al inicio.

---

### 5.2 Autenticación

#### `php/login.php`
**Método**: POST | **Datos**: `{ email, password }`

Pasos internos:
1. Valida que el método es POST
2. Lee JSON del body con `file_get_contents('php://input')`
3. Valida que email y password no estén vacíos
4. Valida formato de email con `filter_var(FILTER_VALIDATE_EMAIL)`
5. Busca el usuario en BD con `SELECT ... WHERE email = ?` (prepared statement)
6. Verifica contraseña con `password_verify($password, $hash)`
7. Si OK: `session_regenerate_id(true)` (seguridad anti-fixation) y guarda en `$_SESSION['usuario']`
8. Devuelve JSON con datos del usuario

**Respuestas**:
- `200 OK` → login correcto
- `401 Unauthorized` → email o contraseña incorrectos
- `400 Bad Request` → datos inválidos

---

#### `php/registro.php`
**Método**: POST | **Datos**: `{ nombre, apellido, email, telefono, password }`

Pasos internos:
1. Valida todos los campos obligatorios
2. Valida formato email
3. Valida que la contraseña tenga mínimo 6 caracteres
4. Comprueba que el email **no esté ya registrado** (SELECT)
5. Hace `password_hash($password, PASSWORD_DEFAULT)` → bcrypt
6. Inserta en tabla `usuarios`

**Respuestas**:
- `201 Created` → registrado correctamente
- `400` → email ya existe o datos inválidos

---

#### `php/cerrar_sesion.php`
**Método**: POST

1. Vacía `$_SESSION`
2. Destruye la cookie de sesión
3. Llama a `session_destroy()`

---

### 5.3 Servicios

#### `php/obtener_servicios.php`
**Método**: GET | **Parámetros opcionales**: `?id=X`, `?tipo=peluqueria`, `?categoria=estetica`

- Si se pasa `?id=X` → devuelve un único servicio
- Si se pasa `?tipo` o `?categoria` → filtra por categoría usando `resolverTipoServicio()`
- Sin parámetros → devuelve **todos** los servicios

Hace JOIN con `tipo_servicios` para incluir la `categoria` en la respuesta.

---

#### `php/tipo_servicio_helper.php`
Funciones de utilidad para resolver el tipo de servicio:

- `obtenerTipoServicioPorCategoria($con, $categoria)` → busca por nombre ('peluqueria'/'estetica')
- `obtenerTipoServicioPorId($con, $id)` → busca por ID numérico
- `resolverTipoServicio($con, $tipo, $categoria)` → combina los dos anteriores, acepta tanto ID como nombre

---

#### `php/anadir_servicio.php`
**Método**: POST (FormData) | **Protegido**: solo admin

1. Comprueba sesión admin
2. Valida nombre, precio (numérico ≥0), duración (entero >0), tipo de servicio
3. `INSERT INTO servicios ...`

---

#### `php/modificar_servicio.php`
**Método**: POST (FormData) | **Protegido**: solo admin

- Igual que añadir pero hace `UPDATE servicios SET ... WHERE id = ?`

---

#### `php/borrar_servicio.php`
**Método**: POST (FormData con `id`) | **Protegido**: solo admin

- `DELETE FROM servicios WHERE id = ?`

---

### 5.4 Reservas (lógica de cliente)

#### `php/reserva_cliente_helper.php`
El fichero más complejo del proyecto. Define funciones clave:

---

**`usuarioAutenticado()`**
- Lee `$_SESSION['usuario']` y lo devuelve o `null`.

**`requerirUsuarioJson()`**
- Llama a `usuarioAutenticado()`.
- Si no hay sesión → responde HTTP 401 y termina.
- Protege los endpoints que requieren estar logado.

---

**`normalizarFechaReserva($fechaHora)`**
- Convierte `"2026-05-20T10:30"` → `"2026-05-20 10:30:00"` (formato MySQL).
- Reemplaza la `T` por espacio y formatea con `DateTime`.

---

**`obtenerServicioReserva($con, $servicioId)`**
- Hace SELECT del servicio con JOIN a `tipo_servicios`.
- Devuelve array con todos los datos del servicio o `null`.

---

**`obtenerHorarioDia($con, $fecha)`**
- Convierte la fecha al día de la semana en español (`diaSemanaReserva()`).
  - Ejemplo: '2026-05-20' → 'Miércoles'
- Busca en tabla `horarios` si hay entrada para ese día.
- Si el salón está cerrado ese día, devuelve `null`.

---

**`calcularFinReserva($inicio, $duracionMinutos)`**
- Suma los minutos de duración a la fecha/hora de inicio.
- Ejemplo: `"2026-05-20 10:00:00"` + 90 min → `"2026-05-20 11:30:00"`

---

**`haySolapamientoReserva($con, $inicioNuevo, $finNuevo)`**
La función anti-solapamiento. Consulta SQL:
```sql
SELECT r.id FROM reservas r
INNER JOIN servicios s ON r.servicio_id = s.id
WHERE r.estado IN ('pendiente', 'confirmada')
  AND ? < DATE_ADD(r.fecha_hora, INTERVAL s.duracion_minutos MINUTE)
  AND ? > r.fecha_hora
LIMIT 1
```
- Devuelve `true` si hay **alguna** reserva que se solape con el nuevo hueco.
- Lógica de solapamiento: dos intervalos [A,B] y [C,D] se solapan si `A < D AND B > C`.

---

**`validarFechaHoraDisponible($con, $servicio, $fechaHora)`**
Orquesta todas las validaciones antes de crear una reserva:
1. Comprueba que la fecha no sea en el pasado
2. Comprueba que haya horario para ese día
3. Comprueba que la reserva quepa dentro del horario de apertura/cierre
4. Comprueba que no haya solapamiento con otra reserva

Devuelve `null` si todo está bien, o un mensaje de error.

---

**`generarDisponibilidad($con, $servicio, $fecha)`**
Genera todos los slots disponibles para una fecha concreta:
1. Obtiene el horario del día
2. Itera de apertura a cierre en pasos de **30 minutos**
3. Para cada slot, calcula si cabe el servicio y si no hay solapamiento
4. Solo incluye slots futuros (no pasados)
5. Devuelve array `[{hora: "10:00", fecha_hora: "2026-05-20T10:00:00"}, ...]`

---

#### `php/crear_reserva.php`
**Método**: POST | **Requiere sesión** (cliente logado)

```
1. Llama a requerirUsuarioJson() → si no hay sesión, HTTP 401
2. Lee servicio_id y fecha_hora del body JSON
3. Normaliza la fecha con normalizarFechaReserva()
4. Obtiene el servicio de BD
5. Llama a validarFechaHoraDisponible() → si hay error, HTTP 400
6. INSERT INTO reservas (usuario_id, servicio_id, fecha_hora, estado='pendiente')
7. UPDATE servicios SET reservas = reservas + 1 (contador)
8. Devuelve JSON con los datos de la reserva creada
```

---

#### `php/reservas_disponibilidad.php`
**Método**: GET | `?servicio_id=X&fecha=YYYY-MM-DD`

- Valida el formato de la fecha con regex `^\d{4}-\d{2}-\d{2}$`
- Llama a `generarDisponibilidad()` del helper
- Devuelve el array de slots disponibles

---

#### `php/mis_reservas.php`
**Método**: GET | **Requiere sesión**

- Llama a `requerirUsuarioJson()`
- Hace SELECT de todas las reservas del usuario con JOIN a servicios y tipo_servicios
- Ordena por fecha_hora DESC (más recientes primero)
- Devuelve array de reservas con datos del servicio embebidos

---

### 5.5 Menú dinámico

#### `php/obtener_menu_principal.php`
Genera el menú de navegación de la cabecera:
1. Busca las categorías 'peluqueria' y 'estetica' en `tipo_servicios`
2. Añade "Promociones" si hay alguna en la tabla
3. Añade "Bonos" si hay alguno en la tabla
4. Devuelve array de `{label, slug, href}` → el JS lo renderiza como `<a>` tags

---

#### `php/obtener_menu_servicios.php`
Menú lateral más detallado (para backoffice):
- Devuelve servicios separados en: `peluqueria`, `tratamientos` (queratina, botox...), `estetica`, `bonos`
- Usa una función interna `$esTratamientoCapilar()` que detecta si el nombre contiene palabras como "tratamiento", "queratina", "botox"

---

### 5.6 Promociones y bonos

#### `php/obtener_promociones.php`
```sql
SELECT ... FROM promociones WHERE activa = 1 ORDER BY fecha_inicio ASC
```

#### `php/obtener_bonos.php`
```sql
SELECT ... FROM bonos WHERE activa = 1 ORDER BY fecha_inicio ASC
```

Ambos son endpoints GET simples que devuelven JSON con los registros activos.

---

### 5.7 Horarios (Admin)

Todos los ficheros de `admin/horarios/` usan `requireAdminJson()`.

#### `admin/horarios/index.php` — GET
Devuelve todos los horarios ordenados por día (Lunes → Sábado).

#### `admin/horarios/crear.php` — POST
1. Lee `dia_semana`, `horario_inicio`, `horario_fin` del body
2. Valida el día con `esDiaHorarioValido()` (acepta solo Lunes-Sábado)
3. Valida el rango con `validarRangoHorario()` (inicio < fin, formato HH:mm)
4. `INSERT INTO horarios`

#### `admin/horarios/actualizar.php` — PUT o POST
- URL: `?id=X`
- Actualiza `horario_inicio` y `horario_fin` de un horario existente
- Comprueba que el horario exista antes de actualizar

#### `admin/horarios/borrar.php` — DELETE o POST
- URL: `?id=X`
- `DELETE FROM horarios WHERE id = ?`

#### `admin/horarios/horario_helper.php`
Funciones de validación:
- `normalizarHoraHorario($hora)` → acepta `"09:00"` o `"09:00:00"`, normaliza a `"09:00:00"`
- `esDiaHorarioValido($dia)` → comprueba que esté en la lista de días permitidos
- `validarRangoHorario($inicio, $fin)` → devuelve `[$inicio, $fin, $error]` o error

---

### 5.8 Reservas (Admin)

Todos los ficheros de `admin/reservas/` usan `requireAdminJson()`.

#### `admin/reservas/calendario/index.php` — GET
Devuelve **todas las reservas no canceladas** formateadas para FullCalendar:
```json
{
  "id": 5,
  "title": "Manicura - Juan García",
  "start": "2026-05-20T10:00:00",
  "end": "2026-05-20T11:00:00",
  "estado": "pendiente",
  "cliente": { ... },
  "servicio": { ... }
}
```

#### `admin/reservas/detalle.php` — GET `?id=X`
Devuelve los detalles completos de una reserva (cliente + servicio).

#### `admin/reservas/estado.php` — PATCH o POST `?id=X`
Cambia el estado de una reserva: `pendiente` → `confirmada` o `cancelada`.
Valida que el nuevo estado sea uno de los tres válidos.

#### `admin/reservas/reprogramar.php` — PATCH o POST `?id=X`
Cambia la fecha/hora de una reserva:
1. Normaliza la nueva `fecha_hora`
2. Calcula el nuevo `fin` con la duración del servicio
3. Verifica que la nueva hora esté dentro del horario laboral
4. Verifica que no haya solapamiento con **otras** reservas (excluye la propia)
5. `UPDATE reservas SET fecha_hora = ? WHERE id = ?`

#### `admin/reservas/reserva_helper.php`
Helper compartido por los endpoints de admin:
- `mapearReserva($row)` → transforma una fila SQL en el objeto JSON que usa FullCalendar
- `obtenerReservaDetalle($con, $id)` → SELECT completo de una reserva con JOIN
- `haySolapamiento($con, $reservaId, $inicio, $fin)` → como el de cliente pero excluye la propia reserva
- `calcularFin($inicio, $duracion)` → suma duración
- `normalizarFechaHora($fechaHora)` → normaliza formato

---

## 6. JavaScript — Frontend detallado

### 6.1 `script.js` — Base de todas las páginas
Se incluye en **todas** las páginas HTML. Maneja:

#### Vídeo hero (página de inicio)
```
playlist = ["video-pleo-mujer.mp4", "playa.mp4"]
```
- Usa **dos elementos `<video>`** con crossfade suave.
- Cuando queda `0.8 segundos` del vídeo activo, prepara el siguiente (carga en segundo plano) y hace el swap.
- Clases CSS: `is-active` controla qué vídeo se ve.

#### Sistema de modales (login/registro)
- Busca todos los `[data-modal-open]` y `[data-modal-close]`.
- `openModal(modalId)` → añade clase `is-open` al modal.
- `closeAllModals()` → quita `is-open` de todos.
- Cierra con tecla `Escape`.
- Expone `window.openAuthModal` y `window.closeAuthModals` para que otros scripts los usen.

#### Gestión de sesión en la UI
```
setAuthenticatedUser(usuario):
  - Si usuario → muestra nombre, oculta botón "Entrar", muestra menú de usuario
  - Si admin → muestra enlace al backoffice
  - Si null → modo invitado
```
- Al cargar la página llama a `fetch("php/sesion.php")` para saber si hay sesión.
- El botón de logout llama a `fetch("php/cerrar_sesion.php")` y resetea la UI.
- Expone `window.setAuthenticatedUser` para que `login.js` lo llame tras login exitoso.

#### Menú de navegación dinámico
- Llama a `fetch("php/obtener_menu_principal.php")`.
- Renderiza los `<a>` tags del menú con los datos del servidor.
- Marca como `is-active` el enlace del menú que corresponde a la página actual.

---

### 6.2 `login.js` — Formulario de login
Funciona **con el modal** dentro de las páginas o con la página `login.html` independiente.

Flujo:
1. Escucha `submit` del `#loginForm`
2. Valida email y password en el navegador (evita petición innecesaria al servidor)
3. `fetch("php/login.php", { method: "POST", body: JSON.stringify({email, password}) })`
4. Si OK:
   - Llama a `window.setAuthenticatedUser(result.usuario)` → actualiza UI
   - Llama a `window.closeAuthModals()` → cierra el modal
5. Si error → muestra mensaje en rojo

---

### 6.3 `registro.js` — Formulario de registro
Similar a login.js pero con más validaciones:
1. Valida los 5 campos (nombre, apellido, email, teléfono, password)
2. Valida longitud mínima de contraseña (6 caracteres)
3. `fetch("php/registro.php", { method: "POST", body: JSON.stringify({...}) })`
4. Si OK → abre el modal de login automáticamente con `window.openAuthModal("loginModal")`

---

### 6.4 `servicios.js` — Páginas de peluquería y estética
Script simple envuelto en IIFE `(function(){...})()` para no contaminar el scope global.

1. Lee `document.body.dataset.serviceCategory` → el HTML pone `data-service-category="peluqueria"` o `"estetica"`
2. Llama a `fetch("php/obtener_servicios.php?tipo=peluqueria")`
3. Renderiza cards de servicio con `renderService(service)`
4. Cada card es un `<a href="reservar.html?servicio_id=X">` → preselecciona el servicio en la página de reservas

**Seguridad XSS**: usa `escapeHtml()` en todos los datos del servidor antes de insertarlos en el DOM.

---

### 6.5 `ofertas.js` — Páginas de promociones y bonos
IIFE similar a servicios.js:

1. Lee `document.body.dataset.offerType` → `"bonos"` o `"promociones"`
2. Llama al endpoint correcto: `obtener_bonos.php` o `obtener_promociones.php`
3. Renderiza cards con título, descripción, rango de fechas y precio
4. Los clicks en las cards están capturados (previene navegación, para mostrar detalle en el futuro)

---

### 6.6 `reservas.js` — El script más complejo
IIFE que controla toda la página `reservar.html`. Variables de estado:
```javascript
let services = [];         // todos los servicios
let selectedCategory = "peluqueria";
let selectedService = null;
let selectedSlot = null;    // fecha_hora seleccionada
let currentUser = null;
```

#### Flujo principal:
```
Carga:
  loadSession() → sabe si hay usuario logado → loadMyBookings()
  loadServices() → carga servicios → si viene ?servicio_id en URL, lo preselecciona
  setMinDate() → el input de fecha no puede ir al pasado

Interacción:
  Clic en categoría → setCategory() → renderServices()
  Clic en servicio → selectService() → loadAvailability()
  Cambio de fecha → loadAvailability()
  Clic en slot → selectedSlot = slot, marca como is-selected
  Clic en "Confirmar" → confirmReservation()
```

#### `loadAvailability()`
- `fetch("php/reservas_disponibilidad.php?servicio_id=X&fecha=YYYY-MM-DD")`
- Renderiza botones de hora con `renderSlots(slots)`

#### `confirmReservation()`
- Si no hay sesión → abre modal de login
- Si hay sesión → `fetch("php/crear_reserva.php", POST)` con `{servicio_id, fecha_hora}`
- Tras éxito: recarga disponibilidad y mis reservas

#### `updateSummary()`
- Muestra en tiempo real el resumen de lo seleccionado (servicio, precio, fecha, hora)
- Activa/desactiva el botón "Confirmar reserva"

#### `window.setAuthenticatedUser` override
- Extiende la función global para que, además de actualizar la UI, recargue las reservas del usuario cuando hace login/logout.

---

### 6.7 `backoffice.js` — Panel de administración
Script para `backoffice.html`. Primero verifica que el usuario sea admin:

```javascript
const isAdmin = await verifyAdmin(); // fetch("php/sesion.php")
if (!isAdmin) {
    blocked.hidden = false; // muestra mensaje "No autorizado"
    return;
}
app.hidden = false; // muestra el panel
```

#### Tabs (pestañas)
- Dos secciones: "Servicios" y "Horarios"
- `activateSection(name)` cambia qué sección es visible

#### Gestión de servicios
- Tabla con todos los servicios (`loadServices()` → `renderServices()`)
- Botón "Editar" → abre formulario con los datos del servicio (`openForm(service)`)
- Botón "Borrar" → pide confirmación → `fetch("php/borrar_servicio.php")`
- Formulario submit:
  - Si tiene `id` → `modificar_servicio.php`
  - Si no tiene `id` → `anadir_servicio.php`
  - Usa `FormData` (no JSON) porque el PHP lo lee de `$_POST`

#### Gestión de horarios
- Lista de horarios (`loadSchedules()` → `renderSchedules()`)
- Cada horario tiene su propio `<form>` con `data-schedule-form="ID"`
- Guardar horario → `PUT admin/horarios/actualizar.php?id=X` con JSON
- Borrar horario → `DELETE admin/horarios/borrar.php?id=X`
- Formulario de crear nuevo horario → `POST admin/horarios/crear.php`

---

### 6.8 `admin-calendario.js` — Calendario de reservas
Script para `admin-calendario.html`. Usa la librería externa **FullCalendar**.

#### Verificación admin
Igual que backoffice.js: llama a `verifyAdmin()` antes de mostrar nada.

#### `initCalendar()`
1. Carga los horarios del salón (`fetchSchedules()`)
2. Construye `businessHours` para FullCalendar (cuándo está abierto el salón)
3. Calcula `slotMinTime` y `slotMaxTime` basándose en los horarios reales
4. Inicializa FullCalendar con:
   - `initialView: "timeGridWeek"` → vista semanal
   - `locale: "es"` → español
   - `hiddenDays: [0]` → oculta domingos
   - `events` → función async que llama a `admin/reservas/calendario/`
   - `eventClick` → abre el drawer de detalles

#### Drawer de detalles
Panel lateral que aparece al hacer clic en una reserva:
- Muestra datos del cliente (nombre, teléfono, email)
- Datos del servicio (nombre, precio, duración)
- Fecha y hora
- Estado con badge de color (`pendiente`=amarillo, `confirmada`=verde, `cancelada`=rojo)
- Botones: "Confirmar" (solo si pendiente), "Cancelar", formulario de reprogramación

#### Acciones sobre la reserva
- **Confirmar**: `PATCH admin/reservas/estado.php?id=X` con `{estado: "confirmada"}`
- **Cancelar**: confirma con `confirm()` → mismo endpoint con `{estado: "cancelada"}`
- **Reprogramar**: `PATCH admin/reservas/reprogramar.php?id=X` con `{fecha_hora: "..."}`
- Tras cualquier acción: cierra drawer y recarga el calendario con `calendar.refetchEvents()`

#### `diaSemanaMap`
Convierte el nombre del día en español al número que usa FullCalendar:
```javascript
{ "Lunes": 1, "Martes": 2, "Miércoles": 3, ... "Sábado": 6 }
```

---

## 7. Seguridad implementada

| Amenaza | Medida |
|---------|--------|
| **SQL Injection** | Todos los queries usan **prepared statements** con `prepare()` + `bind_param()`. Nunca se concatenan variables en SQL |
| **XSS (Cross-Site Scripting)** | La función `escapeHtml()` en todos los JS escapa `&`, `<`, `>`, `"`, `'` antes de insertar en el DOM |
| **Contraseñas** | `password_hash()` con `PASSWORD_DEFAULT` (bcrypt). Nunca se guarda texto plano |
| **Session Fixation** | `session_regenerate_id(true)` al hacer login |
| **Autorización** | `requireAdminJson()` en todas las rutas admin. Checks de `rol === 'admin'` en sesión |
| **Método HTTP** | Cada endpoint verifica el método (`$_SERVER['REQUEST_METHOD']`) y rechaza métodos incorrectos |
| **Validación de datos** | Validación tanto en JS (cliente) como en PHP (servidor). La del servidor es la que realmente protege |
| **CSRF** (parcial) | Las rutas de admin requieren sesión activa con rol admin |

> **Nota**: `php/enviar.php` es código antiguo sin prepared statements — es un fichero legacy que no se usa en el proyecto actual.

---

## 8. Resumen rápido

### Tecnologías utilizadas
- **Frontend**: HTML5, CSS3, JavaScript ES2020+ (async/await, fetch API)
- **Backend**: PHP 8.0+, patrón API REST con respuestas JSON
- **BD**: MySQL/MariaDB con InnoDB
- **Librería**: FullCalendar v6 (solo en admin-calendario)
- **Servidor**: Apache (XAMPP)

### Patrones de diseño usados
- **Helper files**: lógica reutilizable en `*_helper.php`
- **IIFE** en JS: evita variables globales en scripts de página
- **Middleware pattern**: `requireAdminJson()` como guard
- **API REST**: cada URL PHP = un recurso/acción, responde JSON

### Flujo de roles
```
Usuario no logado:
  → Puede ver servicios, promociones, bonos
  → Al intentar reservar → redirige a login

Usuario cliente:
  → Puede reservar servicios
  → Puede ver sus propias reservas

Usuario admin:
  → Acceso a backoffice (gestión servicios + horarios)
  → Acceso al calendario de reservas
  → Puede confirmar, cancelar, reprogramar cualquier reserva
```

### Puntos clave a mencionar en la presentación
1. **API REST en PHP puro**: no hay framework, todo hecho a mano con mysqli prepared statements
2. **Anti-solapamiento de reservas**: la lógica más compleja — consulta SQL con intervalos de tiempo
3. **Generación de slots**: itera de apertura a cierre en pasos de 30 min, filtra ocupados y pasados
4. **Seguridad**: XSS escaping en JS, prepared statements en PHP, bcrypt para contraseñas
5. **Roles**: `$_SESSION['usuario']['rol']` controla el acceso a todas las rutas admin
6. **Menú dinámico**: el servidor decide qué aparece en el menú según qué haya en la BD
