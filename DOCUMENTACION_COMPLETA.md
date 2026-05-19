# DreamColors — Documentación técnica completa

## ÍNDICE

1. [Cómo están conectados todos los archivos](#1-cómo-están-conectados-todos-los-archivos)
2. [PHP — admin/horarios/](#2-php--adminhorarios)
3. [PHP — admin/reservas/](#3-php--adminreservas)
4. [JS — script.js](#4-js--scriptjs)
5. [JS — login.js](#5-js--loginjs)
6. [JS — registro.js](#6-js--registrojs)
7. [JS — servicios.js](#7-js--serviciosjs)
8. [JS — ofertas.js](#8-js--ofertasjs)
9. [JS — reservas.js](#9-js--reservasjs)
10. [JS — backoffice.js](#10-js--backofficejs)
11. [JS — admin-calendario.js](#11-js--admin-calendariojs)

---

## 1. Cómo están conectados todos los archivos

### Mapa general de conexiones

```
PÁGINAS PÚBLICAS
────────────────────────────────────────────────────────────
index.html          → script.js
                      script.js → php/sesion.php          (estado de sesión)
                      script.js → php/cerrar_sesion.php   (logout)
                      script.js → php/obtener_menu_principal.php (menú nav)
                      login.js  → php/login.php            (login modal)
                      registro.js → php/registro.php       (registro modal)

peluqueria.html     → script.js + servicios.js
estetica.html       → script.js + servicios.js
                      servicios.js → php/obtener_servicios.php?tipo=X

promociones.html    → script.js + ofertas.js
bonos.html          → script.js + ofertas.js
                      ofertas.js → php/obtener_promociones.php
                      ofertas.js → php/obtener_bonos.php

reservar.html       → script.js + reservas.js
                      reservas.js → php/obtener_servicios.php
                      reservas.js → php/reservas_disponibilidad.php
                      reservas.js → php/crear_reserva.php
                      reservas.js → php/mis_reservas.php
                      reservas.js → php/sesion.php

PÁGINAS DE ADMIN
────────────────────────────────────────────────────────────
backoffice.html     → backoffice.js
                      backoffice.js → php/sesion.php
                      backoffice.js → php/anadir_servicio.php
                      backoffice.js → php/modificar_servicio.php
                      backoffice.js → php/borrar_servicio.php
                      backoffice.js → php/obtener_servicios.php
                      backoffice.js → admin/horarios/          (listar)
                      backoffice.js → admin/horarios/crear.php
                      backoffice.js → admin/horarios/actualizar.php
                      backoffice.js → admin/horarios/borrar.php
                      backoffice.js → php/cerrar_sesion.php

admin-calendario.html → admin-calendario.js
                      admin-calendario.js → php/sesion.php
                      admin-calendario.js → admin/horarios/
                      admin-calendario.js → admin/reservas/calendario/
                      admin-calendario.js → admin/reservas/estado.php
                      admin-calendario.js → admin/reservas/reprogramar.php
                      admin-calendario.js → php/cerrar_sesion.php
```

### Conexiones clave entre JS

```
script.js expone globales:
  window.setAuthenticatedUser(usuario)  ← usada por login.js y reservas.js
  window.openAuthModal(id)              ← usada por login.js, registro.js y reservas.js
  window.closeAuthModals()              ← usada por login.js

login.js:
  Tras login exitoso → llama window.setAuthenticatedUser() → actualiza el header
  Tras login exitoso → llama window.closeAuthModals()       → cierra el modal

registro.js:
  Tras registro exitoso → llama window.openAuthModal("loginModal") → abre el login

reservas.js:
  Envuelve window.setAuthenticatedUser para enterarse de logins desde el modal
  y recargar "Mis reservas" sin recargar la página
```

### Cómo se protegen las rutas de admin

Todos los endpoints de `admin/` incluyen al principio:
```php
require_once __DIR__ . '/../../php/admin_auth.php';
requireAdminJson();
```
`requireAdminJson()` comprueba `$_SESSION['usuario']['rol'] === 'admin'`. Si no es así, devuelve 403 y corta la ejecución. Los JS de admin también verifican el rol antes de mostrar el panel llamando a `php/sesion.php`.

---

## 2. PHP — `admin/horarios/`

Estos cinco archivos forman el **CRUD completo de horarios laborales**. Los horarios definen qué días de la semana trabaja el salón y en qué franja horaria. Afectan a dos cosas: al calendario de FullCalendar (pinta en gris las horas fuera de horario) y a la validación al crear o reprogramar reservas.

---

### `admin/horarios/horario_helper.php`

Librería de funciones puras. No contiene lógica HTTP, solo utilidades que reutilizan los otros archivos de la carpeta.

---

#### `normalizarHoraHorario(?string $hora): ?string`

Convierte un string de hora a formato `HH:mm:ss` o devuelve `null` si no es válido.

```
"09:30"      → "09:30:00"   (añade :00)
"09:30:45"   → "09:30:45"   (ya tiene el formato)
"9:5"        → null         (no cumple el patrón)
null         → null
```

**Paso a paso:**
1. Si es `null` o vacío, devuelve `null`.
2. Elimina espacios con `trim()`.
3. Si tiene formato `HH:mm` (patrón `\d{2}:\d{2}`), le añade `:00`.
4. Comprueba que ahora tiene el formato `HH:mm:ss`. Si no, devuelve `null`.
5. Separa en horas, minutos, segundos y valida rangos: horas 0–23, minutos 0–59, segundos 0–59.
6. Devuelve la hora con `sprintf('%02d:%02d:%02d', ...)` (siempre con cero a la izquierda).

---

#### `esDiaHorarioValido(?string $dia): bool`

Comprueba que el string sea uno de los 6 días laborales permitidos usando `in_array()` con comparación estricta (`true`): `Lunes`, `Martes`, `Miércoles`, `Jueves`, `Viernes`, `Sábado`. El domingo no se acepta porque el salón no trabaja.

---

#### `validarRangoHorario(?string $inicio, ?string $fin): array`

Valida el rango completo y devuelve siempre un array de 3 elementos: `[$horarioInicio, $horarioFin, $error]`. Si hay error los dos primeros son `null`; si todo va bien el tercero es `null`.

**Paso a paso:**
1. Normaliza ambas horas con `normalizarHoraHorario()`.
2. Si cualquiera resulta `null` → error: `'Las horas deben tener formato HH:mm o HH:mm:ss.'`
3. Compara `$horarioInicio >= $horarioFin` (comparación de strings, funciona porque el formato `HH:mm:ss` es lexicográficamente comparable).
4. Si inicio ≥ fin → error: `'La hora de apertura debe ser menor que la hora de cierre.'`
5. Si todo correcto → `[$horarioInicio, $horarioFin, null]`.

---

### `admin/horarios/index.php`

Endpoint **GET** para listar todos los horarios. Lo llama `backoffice.js` y `admin-calendario.js`.

**Qué hace:**
1. Requiere autenticación de admin con `requireAdminJson()`.
2. Ejecuta esta consulta:
   ```sql
   SELECT id, horario_inicio, horario_fin, dia_semana
   FROM horarios
   ORDER BY FIELD(dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado')
   ```
   `FIELD(...)` es una función MySQL que ordena por posición en la lista dada, no alfabéticamente. Así los días siempre aparecen en orden de lunes a sábado.
3. Construye el array de horarios con el `id` casteado a `(int)` para que no llegue como string al JS.
4. Devuelve el array como JSON.

---

### `admin/horarios/crear.php`

Endpoint **POST** para insertar un nuevo horario en la base de datos.

**Paso a paso:**
1. Requiere admin. Solo acepta `POST`, si no devuelve 405.
2. Lee el cuerpo como JSON. Si no es JSON válido, usa `$_POST` como fallback:
   ```php
   $input = json_decode(file_get_contents('php://input'), true);
   if (!is_array($input)) { $input = $_POST; }
   ```
3. Valida el día con `esDiaHorarioValido()`. Si falla → 400 con mensaje claro.
4. Valida el rango horario con `validarRangoHorario()`. Si falla → 400.
5. Inserta en la tabla con consulta preparada:
   ```php
   $stmt = $con->prepare('INSERT INTO horarios (dia_semana, horario_inicio, horario_fin) VALUES (?, ?, ?)');
   $stmt->bind_param('sss', $diaSemana, $horarioInicio, $horarioFin);
   ```
6. Devuelve el horario recién creado con su nuevo `id` (`$stmt->insert_id`).

---

### `admin/horarios/actualizar.php`

Endpoint **PUT/POST** para modificar las horas de inicio y fin de un horario existente. **El día de la semana no se puede cambiar** — solo las horas.

**Paso a paso:**
1. Acepta `PUT` (semánticamente correcto) o `POST` (compatibilidad).
2. El ID viene en la URL: `?id=X`, no en el cuerpo. Se castea a `(int)`.
3. Lee el cuerpo JSON con fallback a POST.
4. Valida el rango horario con `validarRangoHorario()`.
5. **Verifica que el horario existe antes de actualizar:**
   ```php
   $stmt = $con->prepare('SELECT id FROM horarios WHERE id = ? LIMIT 1');
   if ($stmt->get_result()->num_rows === 0) { 404... }
   ```
   Si no existe devuelve 404 (no 400 — la diferencia es semántica: no es un dato inválido, es que no se encontró).
6. Ejecuta el `UPDATE`:
   ```php
   $stmt = $con->prepare('UPDATE horarios SET horario_inicio = ?, horario_fin = ? WHERE id = ?');
   $stmt->bind_param('ssi', $horarioInicio, $horarioFin, $id);
   ```
7. Devuelve el horario actualizado.

---

### `admin/horarios/borrar.php`

Endpoint **DELETE/POST** para eliminar un horario.

**Paso a paso:**
1. Acepta `DELETE` o `POST`.
2. ID en la URL: `?id=X`.
3. Ejecuta el `DELETE` con consulta preparada.
4. **Verifica el resultado después del DELETE, no antes:**
   ```php
   if ($stmt->affected_rows === 0) { 404... }
   ```
   `affected_rows` devuelve cuántas filas se borraron. Si es 0, el registro no existía → 404. Esta es la diferencia con `actualizar.php` que hace la verificación antes con un `SELECT`.

---

## 3. PHP — `admin/reservas/`

Estos archivos gestionan las reservas desde el panel de administrador. Permiten ver el detalle de una reserva, cambiar su estado y reprogramarla.

---

### `admin/reservas/reserva_helper.php`

Librería central con 7 funciones. La usan todos los demás archivos de esta carpeta.

---

#### `formatearFechaMysqlAIso(string $fecha): string`

```php
return str_replace(' ', 'T', $fecha);
```

Convierte `"2024-05-14 10:00:00"` a `"2024-05-14T10:00:00"`. Solo sustituye el espacio por `T`. FullCalendar requiere el formato ISO para parsear fechas correctamente.

---

#### `normalizarFechaHora(?string $fechaHora): ?string`

Acepta tanto `"2024-05-14T10:30"` como `"2024-05-14 10:30:00"` y devuelve siempre el formato MySQL `Y-m-d H:i:s`. Si la fecha no es parseable, devuelve `null`. Internamente sustituye la `T` por un espacio antes de pasarla a `DateTime`.

---

#### `calcularFin(string $inicio, int $duracionMinutos): string`

Suma minutos a una fecha para obtener la hora de fin de una cita:
```php
$date = new DateTime($inicio);
$date->modify('+' . $duracionMinutos . ' minutes');
return $date->format('Y-m-d H:i:s');
```
Ejemplo: inicio `"2024-05-14 10:00:00"` + 45 min = `"2024-05-14 10:45:00"`.

---

#### `mapearReserva(array $row): array`

Transforma una fila plana de la BD (con columnas como `cliente_nombre`, `servicio_id`) en un objeto JSON estructurado y anidado. Calcula también la hora de fin llamando a `calcularFin()`.

Resultado:
```json
{
  "id": 5,
  "title": "Corte de pelo - Juan",
  "start": "2024-05-14T10:00:00",
  "end": "2024-05-14T10:45:00",
  "estado": "pendiente",
  "cliente": { "id": 3, "nombre": "Juan", "apellido": "García", "telefono": "...", "email": "..." },
  "servicio": { "id": 2, "nombre": "Corte de pelo", "precio": 20.0, "duracion_minutos": 45, "categoria": "peluqueria" }
}
```

`title` = `servicio_nombre + " - " + cliente_nombre`. FullCalendar lo muestra directamente en el bloque del calendario.

---

#### `obtenerReservaDetalle(mysqli $con, int $id): ?array`

Busca una reserva por ID con todos sus datos, haciendo 3 JOINs:

```sql
SELECT r.id, r.fecha_hora, r.estado,
       u.id AS usuario_id, u.nombre AS cliente_nombre, ...
       s.id AS servicio_id, s.nombre AS servicio_nombre, s.precio, s.duracion_minutos,
       ts.categoria
FROM reservas r
INNER JOIN usuarios u ON r.usuario_id = u.id
INNER JOIN servicios s ON r.servicio_id = s.id
INNER JOIN tipo_servicios ts ON s.tipoServicio = ts.id
WHERE r.id = ?
LIMIT 1
```

Pasa la fila por `mapearReserva()` antes de devolverla. Devuelve `null` si no existe.

---

#### `haySolapamiento(mysqli $con, int $reservaId, string $inicioNuevo, string $finNuevo): bool`

Detecta si una reserva colisiona en el tiempo con otras reservas activas.

**La lógica del solapamiento:** dos intervalos `[A_inicio, A_fin]` y `[B_inicio, B_fin]` se solapan si:
- `A_inicio < B_fin` **Y** `A_fin > B_inicio`

Consulta SQL:
```sql
SELECT r.id FROM reservas r
INNER JOIN servicios s ON r.servicio_id = s.id
WHERE r.estado IN ('pendiente', 'confirmada')
  AND r.id != ?                                                           -- excluye la propia reserva
  AND ? < DATE_ADD(r.fecha_hora, INTERVAL s.duracion_minutos MINUTE)     -- mi inicio < fin de la otra
  AND ? > r.fecha_hora                                                    -- mi fin > inicio de la otra
LIMIT 1
```

- Excluye la propia reserva (`r.id != ?`) para que al reprogramar no colisione consigo misma.
- Solo considera `pendiente` y `confirmada` (las canceladas no ocupan hueco).
- Si `prepare()` falla, devuelve `true` como medida de seguridad (deniega la operación).

---

#### `estaDentroDeHorario(mysqli $con, string $inicio, string $fin): bool`

Verifica que el bloque de tiempo de una reserva cabe dentro del horario laboral del día.

**Paso a paso:**
1. Si la tabla `horarios` está vacía → devuelve `true` (sin configuración, no hay restricción).
2. Convierte el día de inglés a español con un mapa: `'Monday' => 'Lunes'`, etc. Usa `$inicioDate->format('l')` que devuelve el nombre en inglés.
3. Extrae solo las horas: `$inicioDate->format('H:i:s')` y `$finDate->format('H:i:s')`.
4. Consulta:
   ```sql
   SELECT id FROM horarios
   WHERE dia_semana = ?
     AND horario_inicio <= ?
     AND horario_fin >= ?
   LIMIT 1
   ```
   Si existe un horario en ese día donde `inicio_laboral ≤ inicio_cita` Y `fin_laboral ≥ fin_cita`, la cita cabe. Si no hay resultado, está fuera de horario.

---

### `admin/reservas/detalle.php`

Endpoint **GET** que devuelve todos los datos de una reserva por ID.

**Qué hace:**
1. Requiere admin.
2. Lee `?id=X` de la URL, castea a `(int)`.
3. Si `id <= 0` → 400.
4. Llama a `obtenerReservaDetalle($con, $id)`.
5. Si devuelve `null` → 404.
6. Devuelve el JSON de la reserva.

Usado por `admin-calendario.js` cuando necesita refrescar los datos de una reserva concreta.

---

### `admin/reservas/estado.php`

Endpoint **PATCH/POST** para cambiar el estado de una reserva.

**Paso a paso:**
1. Requiere admin. Acepta `PATCH` (actualización parcial) o `POST`.
2. ID en URL `?id=X`. Estado en el cuerpo JSON: `{ "estado": "confirmada" }`.
3. Valida que el estado sea uno de los tres permitidos con comparación estricta:
   ```php
   $estadosValidos = ['pendiente', 'confirmada', 'cancelada'];
   if (!in_array($estado, $estadosValidos, true)) { 400... }
   ```
4. Verifica que la reserva existe llamando a `obtenerReservaDetalle()`.
5. Ejecuta el UPDATE:
   ```php
   $stmt = $con->prepare('UPDATE reservas SET estado = ? WHERE id = ?');
   $stmt->bind_param('si', $estado, $id);
   ```
6. Devuelve mensaje de éxito y la reserva actualizada (llamando de nuevo a `obtenerReservaDetalle()`).

---

### `admin/reservas/reprogramar.php`

Endpoint **PATCH/POST** para cambiar la fecha y hora de una reserva. Es el más complejo porque debe validar el horario laboral y los solapamientos.

**Paso a paso completo:**
1. Requiere admin. Acepta `PATCH` o `POST`.
2. ID en URL. Nueva fecha en el cuerpo JSON: `{ "fecha_hora": "2024-05-15T11:00:00" }`.
3. Normaliza la fecha con `normalizarFechaHora()`.
4. Valida que ID > 0 y que la fecha no sea `null`.
5. **Carga la reserva original** con `obtenerReservaDetalle()` — necesita la duración del servicio para calcular el fin.
6. Calcula el fin de la nueva reserva:
   ```php
   $finNuevo = calcularFin($fechaHora, (int)$reserva['servicio']['duracion_minutos']);
   ```
7. **Primera validación:** `estaDentroDeHorario($con, $fechaHora, $finNuevo)`. Si está fuera → 400.
8. **Segunda validación:** `haySolapamiento($con, $id, $fechaHora, $finNuevo)`. Si se solapa → 400.
9. Si pasa ambas validaciones, ejecuta el UPDATE:
   ```php
   $stmt = $con->prepare('UPDATE reservas SET fecha_hora = ? WHERE id = ?');
   ```
10. Devuelve la reserva reprogramada.

---

## 4. JS — `script.js`

**Páginas donde carga:** todas las públicas (`index.html`, `peluqueria.html`, `reservar.html`, etc.)

Es el script principal del sitio. Gestiona tres sistemas independientes.

---

### Sistema de vídeos con crossfade

Solo se activa si hay exactamente dos elementos `.hero__video` en el DOM (únicamente en `index.html`).

**Idea general:** dos `<video>` están superpuestos. Solo uno es visible (el que tiene clase `is-active`). Mientras uno se reproduce, el otro se precarga en segundo plano. Cuando el activo está a 0.8s del final, se hace un crossfade.

**Variables de estado:**
```js
let activeVideoSlot = 0;      // qué índice del array (0 o 1) está activo ahora
let activePlaylistIndex = 0;  // qué vídeo de la playlist está sonando
let isTransitioning = false;  // bandera para no iniciar dos transiciones a la vez
```

**`playVideo(video)`** — llama a `.play()` y silencia el error si el navegador rechaza la reproducción automática (ocurre cuando el usuario no ha interactuado aún con la página).

**`resetVideo(video)`** — para el vídeo y lo rebobina. Comprueba `readyState > 0` antes de escribir `currentTime` para evitar errores cuando el vídeo no tiene metadatos cargados.

**`setVideoSource(video, src)`** — asigna una fuente y llama `.load()` para precargar. Comprueba que la fuente no sea ya la asignada (`video.dataset.src === src`) para no interrumpir la descarga innecesariamente.

**`getNextPlaylistIndex()`** — usa módulo (`%`) para hacer bucle infinito: con 2 vídeos, si el actual es 0 devuelve 1; si es 1 devuelve 0.

**`prepareStandbyVideo()`** — prepara el vídeo que NO está activo. `1 - activeVideoSlot` alterna entre 0 y 1 (si slot activo es 0, el de espera es el 1).

**`swapVideos()`** — hace el crossfade:
1. `isTransitioning = true` evita llamadas dobles.
2. Si el siguiente vídeo ya está listo (`readyState >= 3`), activa inmediatamente. Si no, espera al evento `canplay` con `{ once: true }`.
3. Al activar: añade `is-active` al nuevo, quita `is-active` al anterior. CSS controla el fade con `opacity` y `transition`.
4. Tras 900ms actualiza los índices, rebobina el vídeo que quedó en espera y desactiva la bandera.

**Listeners:**
- `timeupdate` se dispara continuamente. Cuando el tiempo restante ≤ 0.8s llama a `swapVideos()`.
- `ended` es el fallback por si `timeupdate` no lo detectó a tiempo.

**Arranque:** asigna el primer vídeo, lo activa y empieza a reproducir. Prepara el segundo en segundo plano.

---

### Sistema de modales

Gestiona los modales de login y registro que se abren sin salir de la página.

**`openModal(modalId, trigger)`:**
1. Cierra cualquier modal abierto antes de abrir el nuevo.
2. Añade `is-open` al modal, `login-modal-open` al body (bloquea el scroll).
3. Mueve el foco al primer `<input>` del modal (accesibilidad).
4. Guarda `trigger` en `lastModalTrigger` para devolverle el foco al cerrar.

**`closeModal(modal, shouldRestoreFocus)`:**
1. Quita `is-open` del modal.
2. Solo quita `login-modal-open` del body si no queda ningún otro modal abierto.
3. Si `shouldRestoreFocus` es `true`, devuelve el foco al elemento que abrió el modal.

**Exposición global:**
```js
window.openAuthModal = openModal;
window.closeAuthModals = closeAllModals;
```
Se exponen como globales para que `login.js` y `registro.js` puedan llamarlas desde sus propios scopes.

**Tres formas de cerrar:** botón X, fondo oscuro (`data-modal-close`) y tecla Escape.

---

### Gestión de sesión y menú de usuario

**`setAuthenticatedUser(usuario)`** — actualiza el header según el estado de sesión:
- Sin usuario: muestra enlace "Registro / Login", oculta nombre y dropdown.
- Con usuario: muestra nombre y apellido, oculta el enlace de registro, muestra el dropdown. Si `rol === "admin"` muestra el enlace al Backoffice.

Se expone como `window.setAuthenticatedUser` para que `login.js` la llame tras un login exitoso.

**`loadSession()`** — al cargar la página llama a `php/sesion.php` para saber si hay sesión activa y actualiza la UI.

**Botón logout** — llama a `php/cerrar_sesion.php` y luego limpia la UI con `setAuthenticatedUser(null)`. Usa `finally` para garantizar que la UI se limpia aunque falle la petición de red.

---

### Menú dinámico

**`loadMainMenu()`** — llama a `php/obtener_menu_principal.php` para obtener los items del menú (peluquería, estética, promociones, bonos) y los renderiza como enlaces. Usa `finally` para ocultar el texto "Cargando menú..." tanto si la carga fue bien como si falló.

**`renderMainMenu(items)`** — para saber qué enlace marcar como activo lee `document.body.dataset.activeMenu`. Cada página HTML declara `data-active-menu="peluqueria"` (o el nombre correspondiente) en su `<body>`.

---

## 5. JS — `login.js`

**Páginas donde carga:** `login.html` y el modal embebido en cualquier página que tenga `script.js`.

Gestiona el envío del formulario de login `#loginForm`.

**`showLoginMessage(message, type)`** — muestra mensajes en `#loginMensaje` usando `textContent` (no `innerHTML`) para seguridad.

**Evento submit:**
1. `preventDefault()` evita recarga de página.
2. Valida localmente: campos no vacíos, formato de email con regex `/^[^\s@]+@[^\s@]+\.[^\s@]+$/`.
3. Envía `POST` a `php/login.php` con JSON.
4. Si hay error HTTP, muestra el mensaje del servidor.
5. Si es exitoso:
   - Llama a `window.setAuthenticatedUser(result.usuario)` → actualiza el header.
   - Llama a `window.closeAuthModals(false)` → cierra el modal sin restaurar el foco (parámetro `false`).

---

## 6. JS — `registro.js`

**Páginas donde carga:** `registro.html` y el modal embebido.

Gestiona el formulario de registro `#registroForm`.

Tiene dos funciones de mensajes:
- `resgitroMensajes()` → muestra mensajes en `#registroMensaje` (errores del propio formulario).
- `showLoginMessageAfterRegister()` → deja un mensaje en `#loginMensaje` para que aparezca cuando el usuario abra el formulario de login.

**Evento submit:**
1. Valida todos los campos: todos obligatorios, email con regex, contraseña mínimo 6 caracteres (misma regla que el backend).
2. Envía `POST` a `php/registro.php` con JSON.
3. Si hay error (ej: email duplicado), muestra el mensaje del servidor.
4. Si es exitoso:
   - Limpia el formulario con `form.reset()`.
   - Deja un mensaje verde preparado en el formulario de login.
   - Abre el modal de login con `window.openAuthModal("loginModal")`.

---

## 7. JS — `servicios.js`

**Páginas donde carga:** `peluqueria.html`, `estetica.html`.

Muestra el catálogo de servicios de una categoría. Está envuelto en una **IIFE** para que sus variables no contaminen el scope global.

```js
const serviceCategory = document.body.dataset.serviceCategory || "";
```
Lee la categoría del `<body>`. Cada página tiene `data-service-category="peluqueria"` o `data-service-category="estetica"`. Si está vacío, no hace nada.

**`renderService(service)`** — genera el HTML de una tarjeta. Cada tarjeta es un `<a>` que enlaza a `reservar.html?servicio_id=X`. Usa `encodeURIComponent()` en la URL y `escapeHtml()` en todos los valores dinámicos.

**`loadServices()`:**
1. Muestra "Cargando servicios...".
2. Llama a `php/obtener_servicios.php?tipo={categoria}`.
3. Si no hay servicios, muestra mensaje vacío.
4. Renderiza todas las tarjetas de una vez con `.map().join("")`.
5. Cualquier error de red muestra mensaje genérico (no expone detalles técnicos).

---

## 8. JS — `ofertas.js`

**Páginas donde carga:** `promociones.html`, `bonos.html`.

Funciona igual que `servicios.js` pero para promociones y bonos. También es una IIFE.

```js
const offerType = document.body.dataset.offerType || "";
```

**`getEndpoint()`** — elige el endpoint según el tipo:
```js
return offerType === "bonos" ? "php/obtener_bonos.php" : "php/obtener_promociones.php";
```
Un solo script sirve para dos páginas distintas.

**`getPrice(item)`** — las promociones tienen `precio_promocion` y los bonos tienen `precio`. El operador `??` (nullish coalescing) usa `precio_promocion` si existe y no es `null/undefined`, si no usa `precio`.

**`formatDate(value)`** — convierte `"2024-06-01"` a `"01/06/2024"` manualmente (sin `new Date()`) para evitar problemas de zona horaria al parsear fechas sin hora.

**`renderOffer(item)`** — muestra título, descripción, precio y rango de fechas. Si alguna de las fechas no existe, no muestra el rango.

**Listener de click:** los enlaces tienen `href="#"`. El listener intercepta el click y llama `preventDefault()` para que no haga scroll al top. La funcionalidad de detalle de oferta no está implementada.

---

## 9. JS — `reservas.js`

**Páginas donde carga:** `reservar.html`.

El archivo más complejo. Gestiona todo el flujo de reservas del cliente. Es una **IIFE** completa para aislar su estado.

---

### Variables de estado

```js
let services = [];              // todos los servicios cargados del servidor
let selectedCategory = "peluqueria";  // categoría activa en los botones
let selectedService = null;     // servicio que el usuario ha elegido
let selectedSlot = null;        // fecha_hora del hueco elegido ("2024-05-14T10:30:00")
let currentUser = null;         // datos del usuario en sesión
```

Todo el comportamiento visual depende de estas variables. `updateSummary()` se llama después de cada cambio para mantener la UI sincronizada.

```js
const params = new URLSearchParams(window.location.search);
const preselectedServiceId = params.get("servicio_id");
```
Lee `?servicio_id=X` de la URL para preseleccionar el servicio si se viene desde una tarjeta.

---

### Funciones de formato

**`formatDate(value)`** — añade `T00:00:00` al string de fecha antes de pasarlo a `new Date()` para forzar interpretación en hora local (no UTC). Devuelve `"martes, 14 de mayo de 2024"`.

**`formatDateTime(value)`** — para fechas con hora: `"14 may 2024, 10:30"`.

**`showAlert(message, type)`** — usa `classList.toggle("is-success", type === "success")` que añade o quita la clase en una sola llamada según la condición. Usa `textContent` para seguridad.

---

### `setMinDate()`

```js
const today = new Date();
const value = [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, "0"),
    String(today.getDate()).padStart(2, "0"),
].join("-");
dateInput.min = value;
```

Construye la fecha de hoy como `YYYY-MM-DD` manualmente. No usa `toISOString()` porque devuelve UTC, lo que en ciertos husos horarios puede dar la fecha de ayer. `padStart(2, "0")` garantiza el cero inicial (ej: `"05"` en lugar de `"5"`).

---

### `setCategory(category)` y `renderServices()`

`setCategory()` actualiza el estado, marca el botón activo visualmente y llama a `renderServices()`.

`renderServices()` filtra el array local `services` por `selectedCategory`. Al cambiar de categoría resetea `selectedSlot` porque el hueco elegido ya no es válido. Los botones de servicio se generan dinámicamente con `data-reservation-service="{id}"` — el listener usa delegación para detectar cuál se clickó.

---

### `renderSelectedService()`

Muestra una ficha con los detalles del servicio (nombre, descripción, precio, duración) debajo de la lista. Si no hay servicio seleccionado la oculta completamente con `hidden = true`.

---

### `selectService(service)`

Al elegir un servicio: guarda el objeto, sincroniza la categoría (importante cuando viene preseleccionado de otra página), limpia el slot y carga la disponibilidad.

---

### `renderSlots(slots)` y `loadAvailability()`

`renderSlots()` recibe el array de huecos del servidor. Cada slot tiene `hora` (texto visible: `"10:30"`) y `fecha_hora` (valor en `data-slot`: `"2024-05-14T10:30:00"`). El usuario ve la hora; el sistema usa `fecha_hora`.

`loadAvailability()` llama a `php/reservas_disponibilidad.php?servicio_id=X&fecha=YYYY-MM-DD`. Usa `encodeURIComponent()` en los parámetros. Se llama automáticamente al seleccionar un servicio o al cambiar la fecha.

---

### `updateSummary()`

Se llama después de cada cambio de estado. **El botón "Confirmar" está `disabled`** hasta que hay tanto `selectedService` como `selectedSlot`. El resumen muestra progresivamente más información: primero solo el servicio, luego la fecha, luego la hora. `selectedSlot.slice(11, 16)` extrae la hora de `"2024-05-14T10:30:00"` → `"10:30"`.

---

### `confirmReservation()`

1. Si no hay sesión activa → muestra aviso y abre el modal de login pasando `confirmButton` como trigger (para que el foco vuelva a él al cerrar el modal).
2. Deshabilita el botón y cambia su texto a "Guardando..." para evitar doble clic.
3. Envía `POST` a `php/crear_reserva.php` con `servicio_id` y `fecha_hora`.
4. Si tiene éxito: limpia el slot, recarga la disponibilidad (el hueco ocupado desaparece) y recarga las reservas del usuario.
5. `finally` siempre restaura el botón a su estado original.

---

### `renderMyBookings(bookings)` y `loadMyBookings()`

Muestra la lista de reservas del usuario. Cada reserva muestra nombre del servicio, categoría, precio, duración, fecha y un badge de estado con clase `my-booking__status--pendiente` (o `confirmada`, `cancelada`) para que CSS aplique colores diferentes.

`loadMyBookings()` solo llama al servidor si `currentUser` no es `null`. Si el usuario no está logueado, renderiza directamente el mensaje "Inicia sesión para ver tus reservas".

---

### Event listeners

Todos usan **delegación de eventos** (listener en el contenedor padre, no en cada botón) porque los botones se recrean dinámicamente en cada render:

- `servicesBox.addEventListener("click", ...)` — detecta click en `[data-reservation-service]`.
- `slotsBox.addEventListener("click", ...)` — detecta click en `[data-slot]`, guarda el slot y marca el botón como seleccionado con `classList.toggle("is-selected", slotButton === button)`.
- `dateInput.addEventListener("change", loadAvailability)` — al cambiar la fecha recarga la disponibilidad.

---

### Intercepción de `window.setAuthenticatedUser`

```js
const originalSetAuthenticatedUser = window.setAuthenticatedUser;
window.setAuthenticatedUser = (usuario) => {
    if (typeof originalSetAuthenticatedUser === "function") {
        originalSetAuthenticatedUser(usuario);
    }
    currentUser = usuario || null;
    loadMyBookings();
};
```

Este bloque **envuelve** la función global de `script.js`. Cuando el usuario hace login desde el modal (dentro de la página de reservas), `login.js` llama a `window.setAuthenticatedUser`. Esta versión envuelta también actualiza `currentUser` dentro del scope de la IIFE y recarga las reservas — sin esto el usuario tendría que recargar la página para ver sus reservas tras iniciar sesión.

---

### Inicialización

```js
setMinDate();
renderSelectedService();
loadServices().catch(...);
loadSession().catch(...);
```

Los `.catch()` en el nivel superior evitan que un error de red rompa la página silenciosamente.

---

## 10. JS — `backoffice.js`

**Páginas donde carga:** `backoffice.html`.

Gestiona el panel de administración con dos secciones: servicios y horarios.

---

### Verificación de acceso y tabs

Al cargar la página llama a `verifyAdmin()` que consulta `php/sesion.php` y comprueba `rol === "admin"`. Si no es admin, muestra el panel "Acceso restringido" y detiene la ejecución.

**`activateSection(sectionName)`** — gestiona las pestañas. Muestra la sección correspondiente ocultando las demás, cierra cualquier formulario abierto y limpia las alertas.

---

### Sección Servicios

**`renderServices()`** — genera la tabla de servicios. Trunca la descripción a 54 caracteres. Los botones Editar y Borrar llevan el ID en `data-edit-service` y `data-delete-service` para el listener delegado.

**`openForm(service)` y `closeForm()`** — el mismo formulario sirve para añadir (sin argumento, campo `id` oculto vacío) y para editar (con el objeto servicio, rellena todos los campos). El PHP distingue entre ambas operaciones por la presencia del campo `id` en el FormData.

**`requestService(url, formData)`** — envía FormData (para los endpoints de servicios que usan `$_POST`).

**`requestJson(url, options)`** — envía y recibe JSON (para los endpoints de horarios). Ambas lanzan excepciones si el servidor devuelve error.

**Listener del formulario de servicios:**
```js
const isEditing = Boolean(formData.get("id"));
const url = isEditing ? "php/modificar_servicio.php" : "php/anadir_servicio.php";
```
`Boolean("")` es `false` → añadir. `Boolean("5")` es `true` → modificar.

**Listener de la tabla (delegación):** al editar, busca el objeto completo en el array `services` (cache local) y lo pasa a `openForm()`. Al borrar, pide confirmación con `confirm()` antes de proceder y construye un FormData manual con solo el campo `id`.

---

### Sección Horarios

**`renderSchedules()`** — genera un `<form>` por cada horario con el día como texto fijo (no editable) y dos `<input type="time">` con los valores actuales. Los formularios llevan el ID del horario en `data-schedule-form`. Usa `toTimeInputValue()` para convertir `"09:30:00"` → `"09:30"` (lo que acepta `input[type=time]`).

**`loadSchedules()`** — llama a `GET admin/horarios/` (la barra final sirve `index.php`), actualiza el array `schedules` y llama a `renderSchedules()`.

**`saveSchedule(form)`** — lee el ID del formulario, lee los valores de los inputs y añade `:00` para convertir `"09:30"` → `"09:30:00"` antes de enviar. Llama a `PUT admin/horarios/actualizar.php?id=X`.

**`createSchedule()`** — lee el formulario de creación y envía `POST admin/horarios/crear.php`. Tras éxito limpia el formulario y recarga la lista.

**`deleteSchedule(id)`** — envía `DELETE admin/horarios/borrar.php?id=X`. Sin cuerpo.

**Listeners de horarios con delegación:**
- `scheduleList` escucha el evento `submit` de los formularios hijos → llama a `saveSchedule(form)`.
- `scheduleList` escucha el evento `click` buscando `[data-delete-schedule]` → pide confirmación y llama a `deleteSchedule(id)`.

Se usa delegación porque los formularios se recrean en cada `renderSchedules()`.

---

### IIFE de inicialización

```js
(async () => {
    const isAdmin = await verifyAdmin();
    if (!isAdmin) { blocked.hidden = false; return; }
    app.hidden = false;
    await loadServices();
    await loadSchedules();
})();
```

Verifica admin, muestra el panel correcto y carga los datos.

---

## 11. JS — `admin-calendario.js`

**Páginas donde carga:** `admin-calendario.html`.

Gestiona el calendario de reservas para administradores usando **FullCalendar**.

---

### Variables globales

```js
let calendar = null;           // instancia de FullCalendar (guardada para llamar refetchEvents)
let currentReservation = null; // reserva abierta actualmente en el drawer lateral
let schedules = [];            // horarios del salón para configurar el calendario
```

---

### `normalizeEvents(events)`

Adapta los datos del servidor al formato de FullCalendar:
- `id` → string obligatoriamente.
- `classNames` → `['reservation-event--pendiente']` etc. para colorear bloques por estado.
- `extendedProps: event` → guarda el objeto completo. Se accede con `info.event.extendedProps` al hacer click.

---

### `fetchSchedules()`, `buildBusinessHours()`, `getCalendarTimeBounds()`

Los horarios se usan para dos cosas en FullCalendar:

**`buildBusinessHours()`** — convierte los horarios al formato que FullCalendar entiende:
```js
{ daysOfWeek: [1], startTime: "09:00", endTime: "20:00" }
```
`diaSemanaMap` traduce de español a número (1=Lunes, 6=Sábado). FullCalendar pinta en gris las horas fuera de `businessHours`.

**`getCalendarTimeBounds()`** — calcula el rango visible de la rejilla ordenando los strings de hora (el sort lexicográfico funciona con `HH:mm:ss`). Si no hay horarios, usa 08:00–21:00 por defecto.

---

### `openDrawer(reservation)` y `renderDetails(reservation)`

**`openDrawer()`:**
1. Guarda la reserva en `currentReservation`.
2. Rellena título y badge de estado.
3. **El botón "Confirmar" solo se muestra si `estado === "pendiente"`** — no tiene sentido confirmar algo ya confirmado.
4. Pre-rellena el formulario de reprogramación con la fecha y hora actuales.
5. Llama a `renderDetails()` para generar la cuadrícula de datos.
6. Hace visible el drawer y actualiza `aria-hidden` para accesibilidad.

**`renderDetails()`** — organiza los datos en pares `[etiqueta, valor]` para iterar fácilmente. Todo pasa por `escapeHtml()`.

---

### `updateStatus(estado)` — compartida por Confirmar y Cancelar

```js
const updateStatus = async (estado) => {
    const result = await requestJson(`admin/reservas/estado.php?id=${currentReservation.id}`, {
        method: "PATCH",
        body: JSON.stringify({ estado }),
    });
    showAlert(result.mensaje, "success");
    closeDrawer();
    await reloadCalendar(); // llama a calendar.refetchEvents()
};
```

Tras confirmar o cancelar, `reloadCalendar()` recarga los eventos de FullCalendar para que el bloque cambie de color visualmente.

---

### `initCalendar()` — configuración de FullCalendar

| Opción | Valor | Significado |
|--------|-------|-------------|
| `initialView` | `"timeGridWeek"` | Vista de semana con rejilla horaria |
| `locale` | `"es"` | Idioma español en cabeceras y botones |
| `allDaySlot` | `false` | Sin fila de eventos de todo el día |
| `slotDuration` | `"00:30:00"` | Franjas de 30 minutos |
| `nowIndicator` | `true` | Línea roja en la hora actual |
| `hiddenDays` | `[0]` | Oculta los domingos |
| `businessHours` | calculado | Horario laboral (gris fuera de horario) |
| `slotMinTime/Max` | calculado | Rango visible de la rejilla |
| `height` | `"auto"` | Altura adaptable al contenido |

**La función `events`** es asíncrona y la llama FullCalendar automáticamente en el primer render y cada vez que se llama a `calendar.refetchEvents()`. Recibe `successCallback` y `failureCallback`.

**`eventClick`:** `info.event.extendedProps` contiene el objeto completo de la reserva guardado en `normalizeEvents()`. Se pasa directamente a `openDrawer()`.

---

### Event listeners del drawer

**Botón Confirmar** → `updateStatus("confirmada")`.

**Botón Cancelar** → pide `confirm()` (es destructivo) → `updateStatus("cancelada")`.

**Formulario Reprogramar:**
```js
body: JSON.stringify({ fecha_hora: `${fecha}T${hora}:00` })
```
Combina el `input[type=date]` y el `input[type=time]` en un ISO string. El PHP validará horario laboral y solapamientos. Si falla, el `catch` muestra el mensaje del servidor directamente al admin.

---

### IIFE de inicialización

```js
(async () => {
    const isAdmin = await verifyAdmin();
    if (!isAdmin) { blocked.hidden = false; return; }
    app.hidden = false;
    await initCalendar();
})();
```

---

## Patrones comunes en todos los archivos JS

| Patrón | Dónde se aplica | Por qué |
|--------|----------------|---------|
| `escapeHtml()` en todo `innerHTML` | Todos | Previene ataques XSS |
| `fetch` + `async/await` | Todos | Sin librerías externas, solo API del navegador |
| Delegación de eventos | Todos los que tienen listas dinámicas | Los botones se recrean en cada render; un listener en el padre sobrevive |
| `window.setAuthenticatedUser` | `script.js`, `login.js`, `reservas.js` | Actualiza el estado de sesión en toda la UI sin recargar la página |
| Mensajes de error del servidor en el `catch` | Todos | `error.message` contiene el `mensaje` devuelto por el PHP |
| `finally` para restaurar botones | `reservas.js`, `backoffice.js` | Garantiza que el botón vuelve a estar activo aunque falle la petición |
| IIFE `(function(){ ... })()` | `servicios.js`, `ofertas.js`, `reservas.js` | Aísla variables y no contamina el scope global |
