const app = document.querySelector("[data-admin-app]");
const blocked = document.querySelector("[data-admin-blocked]");
const logoutButton = document.querySelector("[data-logout-button]");
const alertBox = document.querySelector("[data-alert]");
const loading = document.querySelector("[data-calendar-loading]");
const summary = document.querySelector("[data-calendar-summary]");
const drawer = document.querySelector("[data-reservation-drawer]");
const closeDrawerButton = document.querySelector("[data-close-drawer]");
const detailsBox = document.querySelector("[data-reservation-details]");
const titleBox = document.querySelector("[data-reservation-title]");
const statusBox = document.querySelector("[data-reservation-status]");
const confirmButton = document.querySelector("[data-confirm-reservation]");
const cancelButton = document.querySelector("[data-cancel-reservation]");
const rescheduleForm = document.querySelector("[data-reschedule-form]");

let calendar = null;
let currentReservation = null;
let schedules = [];

const escapeHtml = (value) => {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
};

const showAlert = (message, type = "error") => {
    alertBox.textContent = message;
    alertBox.classList.toggle("is-success", type === "success");
    alertBox.hidden = false;
};

const hideAlert = () => {
    alertBox.hidden = true;
    alertBox.textContent = "";
};

const formatPrice = (value) => {
    return Number(value).toLocaleString("es-ES", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const formatDateTime = (value) => {
    return new Date(value).toLocaleString("es-ES", {
        dateStyle: "medium",
        timeStyle: "short",
    });
};

const formatTime = (value) => {
    return new Date(value).toLocaleTimeString("es-ES", {
        hour: "2-digit",
        minute: "2-digit",
    });
};

const toDateInputValue = (value) => {
    return value.slice(0, 10);
};

const toTimeInputValue = (value) => {
    return value.slice(11, 16);
};

const verifyAdmin = async () => {
    const response = await fetch("php/sesion.php");
    const result = await response.json();
    return result.autenticado && result.usuario && result.usuario.rol === "admin";
};

const normalizeEvents = (events) => {
    return events.map((event) => ({
        id: String(event.id),
        title: event.title,
        start: event.start,
        end: event.end,
        classNames: [`reservation-event--${event.estado}`],
        extendedProps: event,
    }));
};

const diaSemanaMap = {
    Lunes: 1,
    Martes: 2,
    "Miércoles": 3,
    Miercoles: 3,
    Jueves: 4,
    Viernes: 5,
    "Sábado": 6,
    Sabado: 6,
};

const fetchSchedules = async () => {
    const response = await fetch("admin/horarios/");
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.mensaje || "No se pudieron cargar los horarios.");
    }

    schedules = result;
    return schedules;
};

const buildBusinessHours = () => {
    return schedules
        .map((schedule) => {
            const day = diaSemanaMap[schedule.dia_semana];

            if (!day) {
                return null;
            }

            return {
                daysOfWeek: [day],
                startTime: schedule.horario_inicio.slice(0, 5),
                endTime: schedule.horario_fin.slice(0, 5),
            };
        })
        .filter(Boolean);
};

const getCalendarTimeBounds = () => {
    if (schedules.length === 0) {
        return {
            slotMinTime: "08:00:00",
            slotMaxTime: "21:00:00",
        };
    }

    const starts = schedules.map((schedule) => schedule.horario_inicio).sort();
    const ends = schedules.map((schedule) => schedule.horario_fin).sort();

    return {
        slotMinTime: starts[0],
        slotMaxTime: ends[ends.length - 1],
    };
};

const fetchReservations = async () => {
    const response = await fetch("admin/reservas/calendario/");
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.mensaje || "No se pudieron cargar las reservas.");
    }

    summary.textContent = result.length === 0
        ? "No hay reservas pendientes o confirmadas."
        : `${result.length} reservas visibles`;

    return normalizeEvents(result);
};

const renderDetails = (reservation) => {
    const rows = [
        ["Cliente", `${reservation.cliente.nombre} ${reservation.cliente.apellido}`],
        ["Telefono", reservation.cliente.telefono || "Sin telefono"],
        ["Email", reservation.cliente.email],
        ["Servicio", reservation.servicio.nombre],
        ["Categoria", reservation.servicio.categoria],
        ["Precio", `${formatPrice(reservation.servicio.precio)} EUR`],
        ["Duracion", `${reservation.servicio.duracion_minutos} min`],
        ["Fecha", formatDateTime(reservation.start)],
        ["Hora inicio", formatTime(reservation.start)],
        ["Hora fin", formatTime(reservation.end)],
        ["Estado", reservation.estado],
    ];

    detailsBox.innerHTML = rows.map(([label, value]) => `
        <div class="reservation-detail">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(value)}</strong>
        </div>
    `).join("");
};

const openDrawer = (reservation) => {
    currentReservation = reservation;
    hideAlert();
    titleBox.textContent = reservation.title;
    statusBox.textContent = reservation.estado;
    statusBox.className = `reservation-status reservation-status--${reservation.estado}`;
    confirmButton.hidden = reservation.estado !== "pendiente";
    rescheduleForm.elements.fecha.value = toDateInputValue(reservation.start);
    rescheduleForm.elements.hora.value = toTimeInputValue(reservation.start);
    renderDetails(reservation);
    drawer.hidden = false;
    drawer.setAttribute("aria-hidden", "false");
};

const closeDrawer = () => {
    drawer.hidden = true;
    drawer.setAttribute("aria-hidden", "true");
    currentReservation = null;
};

const requestJson = async (url, options = {}) => {
    const response = await fetch(url, {
        headers: {
            "Content-Type": "application/json",
            ...(options.headers || {}),
        },
        ...options,
    });
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.mensaje || "No se pudo completar la accion.");
    }

    return result;
};

const reloadCalendar = async () => {
    if (calendar) {
        await calendar.refetchEvents();
    }
};

const updateStatus = async (estado) => {
    if (!currentReservation) {
        return;
    }

    const result = await requestJson(`admin/reservas/estado.php?id=${currentReservation.id}`, {
        method: "PATCH",
        body: JSON.stringify({ estado }),
    });

    showAlert(result.mensaje, "success");
    closeDrawer();
    await reloadCalendar();
};

const initCalendar = async () => {
    if (!window.FullCalendar) {
        loading.textContent = "No se pudo cargar FullCalendar.";
        return;
    }

    await fetchSchedules();
    const businessHours = buildBusinessHours();
    const { slotMinTime, slotMaxTime } = getCalendarTimeBounds();

    calendar = new FullCalendar.Calendar(document.getElementById("reservasCalendar"), {
        initialView: "timeGridWeek",
        locale: "es",
        allDaySlot: false,
        slotDuration: "00:30:00",
        nowIndicator: true,
        hiddenDays: [0],
        businessHours,
        slotMinTime,
        slotMaxTime,
        height: "auto",
        headerToolbar: {
            left: "prev,next today",
            center: "title",
            right: "timeGridWeek,timeGridDay",
        },
        loading(isLoading) {
            loading.hidden = !isLoading;
        },
        events: async (_info, successCallback, failureCallback) => {
            try {
                const events = await fetchReservations();
                successCallback(events);
            } catch (error) {
                showAlert(error.message);
                failureCallback(error);
            }
        },
        eventClick(info) {
            info.jsEvent.preventDefault();
            openDrawer(info.event.extendedProps);
        },
    });

    calendar.render();
};

closeDrawerButton.addEventListener("click", closeDrawer);

confirmButton.addEventListener("click", async () => {
    try {
        await updateStatus("confirmada");
    } catch (error) {
        showAlert(error.message);
    }
});

cancelButton.addEventListener("click", async () => {
    if (!currentReservation || !confirm("Seguro que quieres cancelar esta reserva?")) {
        return;
    }

    try {
        await updateStatus("cancelada");
    } catch (error) {
        showAlert(error.message);
    }
});

rescheduleForm.addEventListener("submit", async (event) => {
    event.preventDefault();

    if (!currentReservation) {
        return;
    }

    const fecha = rescheduleForm.elements.fecha.value;
    const hora = rescheduleForm.elements.hora.value;

    try {
        const result = await requestJson(`admin/reservas/reprogramar.php?id=${currentReservation.id}`, {
            method: "PATCH",
            body: JSON.stringify({ fecha_hora: `${fecha}T${hora}:00` }),
        });

        showAlert(result.mensaje, "success");
        closeDrawer();
        await reloadCalendar();
    } catch (error) {
        showAlert(error.message);
    }
});

logoutButton.addEventListener("click", async () => {
    await fetch("php/cerrar_sesion.php", { method: "POST" });
    window.location.href = "index.html";
});

(async () => {
    try {
        const isAdmin = await verifyAdmin();

        if (!isAdmin) {
            blocked.hidden = false;
            return;
        }

        app.hidden = false;
        await initCalendar();
    } catch (error) {
        blocked.hidden = false;
    }
})();
