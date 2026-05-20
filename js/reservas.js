 (function () {
const servicesBox = document.querySelector("[data-reservation-services]");
const slotsBox = document.querySelector("[data-reservation-slots]");
const dateInput = document.querySelector("[data-reservation-date]");
const summaryBox = document.querySelector("[data-reservation-summary]");
const confirmButton = document.querySelector("[data-confirm-reservation]");
const alertBox = document.querySelector("[data-reservation-alert]");
const bookingsBox = document.querySelector("[data-my-bookings]");
const selectedServiceBox = document.querySelector("[data-selected-service]");
const categoryButtons = document.querySelectorAll("[data-category-option]");

let services = [];
let selectedCategory = "peluqueria";
let selectedService = null;
let selectedSlot = null;
let currentUser = null;

const params = new URLSearchParams(window.location.search);
const preselectedServiceId = params.get("servicio_id");

const escapeHtml = (value) => {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
};

const formatPrice = (value) => {
    return Number(value).toLocaleString("es-ES", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const formatDate = (value) => {
    return new Date(`${value}T00:00:00`).toLocaleDateString("es-ES", {
        weekday: "long",
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
};

const formatDateTime = (value) => {
    return new Date(value).toLocaleString("es-ES", {
        dateStyle: "medium",
        timeStyle: "short",
    });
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

const setMinDate = () => {
    const today = new Date();
    const value = [
        today.getFullYear(),
        String(today.getMonth() + 1).padStart(2, "0"),
        String(today.getDate()).padStart(2, "0"),
    ].join("-");
    dateInput.min = value;

    if (!dateInput.value) {
        dateInput.value = value;
    }
};

const setCategory = (category) => {
    selectedCategory = category;
    categoryButtons.forEach((button) => {
        button.classList.toggle("is-active", button.dataset.categoryOption === category);
    });
    renderServices();
};

const renderServices = () => {
    const visibleServices = services.filter((service) => service.categoria === selectedCategory);

    selectedSlot = null;
    slotsBox.innerHTML = selectedService
        ? '<p class="reservation-muted">Selecciona una fecha para ver horas.</p>'
        : '<p class="reservation-muted">Selecciona un servicio y una fecha.</p>';

    if (visibleServices.length === 0) {
        servicesBox.innerHTML = '<p class="reservation-muted">No hay servicios disponibles.</p>';
        updateSummary();
        return;
    }

    servicesBox.innerHTML = visibleServices.map((service) => `
        <button class="reservation-service-option${selectedService && String(selectedService.id) === String(service.id) ? " is-selected" : ""}" type="button" data-reservation-service="${escapeHtml(service.id)}">
            <span>${escapeHtml(service.nombre)}</span>
            <strong>${formatPrice(service.precio)} EUR</strong>
        </button>
    `).join("");

    renderSelectedService();
    updateSummary();
};

const renderSelectedService = () => {
    if (!selectedServiceBox) {
        return;
    }

    if (!selectedService) {
        selectedServiceBox.hidden = true;
        selectedServiceBox.innerHTML = "";
        return;
    }

    selectedServiceBox.hidden = false;
    selectedServiceBox.innerHTML = `
        <h3>${escapeHtml(selectedService.nombre)}</h3>
        <p>${escapeHtml(selectedService.descripcion || "Sin descripcion.")}</p>
        <div>
            <strong>${formatPrice(selectedService.precio)} EUR</strong>
            <span>${escapeHtml(selectedService.duracion_minutos)} min</span>
        </div>
    `;
};

const selectService = (service) => {
    selectedService = service;
    selectedCategory = service.categoria;
    setCategory(service.categoria);
    selectedSlot = null;
    renderSelectedService();
    loadAvailability();
};

const renderSlots = (slots) => {
    selectedSlot = null;

    if (!selectedService) {
        slotsBox.innerHTML = '<p class="reservation-muted">Selecciona un servicio.</p>';
        updateSummary();
        return;
    }

    if (!dateInput.value) {
        slotsBox.innerHTML = '<p class="reservation-muted">Selecciona una fecha.</p>';
        updateSummary();
        return;
    }

    if (slots.length === 0) {
        slotsBox.innerHTML = '<p class="reservation-muted">No hay horas disponibles para esa fecha.</p>';
        updateSummary();
        return;
    }

    slotsBox.innerHTML = slots.map((slot) => `
        <button class="reservation-slot" type="button" data-slot="${escapeHtml(slot.fecha_hora)}">
            ${escapeHtml(slot.hora)}
        </button>
    `).join("");
    updateSummary();
};

const loadServices = async () => {
    servicesBox.innerHTML = '<p class="reservation-muted">Cargando servicios...</p>';
    const response = await fetch("php/obtener_servicios.php");
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.mensaje || "No se pudieron cargar los servicios.");
    }

    services = result;

    if (preselectedServiceId) {
        const service = services.find((item) => String(item.id) === String(preselectedServiceId));

        if (service) {
            selectedService = service;
            selectedCategory = service.categoria;
        }
    }

    setCategory(selectedCategory);

    if (selectedService) {
        loadAvailability();
    }
};

const loadAvailability = async () => {
    if (!selectedService || !dateInput.value) {
        renderSlots([]);
        return;
    }

    slotsBox.innerHTML = '<p class="reservation-muted">Buscando horas disponibles...</p>';

    try {
        const response = await fetch(`php/reservas_disponibilidad.php?servicio_id=${encodeURIComponent(selectedService.id)}&fecha=${encodeURIComponent(dateInput.value)}`);
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.mensaje || "No se pudo cargar la disponibilidad.");
        }

        renderSlots(result);
    } catch (error) {
        slotsBox.innerHTML = `<p class="reservation-muted">${escapeHtml(error.message)}</p>`;
        updateSummary();
    }
};

const updateSummary = () => {
    confirmButton.disabled = !selectedService || !selectedSlot;

    if (!selectedService) {
        summaryBox.innerHTML = '<p class="reservation-muted">Todavia no has elegido una cita.</p>';
        return;
    }

    const rows = [
        ["Servicio", selectedService.nombre],
        ["Categoria", selectedService.categoria],
        ["Precio", `${formatPrice(selectedService.precio)} EUR`],
        ["Duracion", `${selectedService.duracion_minutos} min`],
    ];

    if (dateInput.value) {
        rows.push(["Fecha", formatDate(dateInput.value)]);
    }

    if (selectedSlot) {
        rows.push(["Hora", selectedSlot.slice(11, 16)]);
    }

    summaryBox.innerHTML = rows.map(([label, value]) => `
        <div class="reservation-summary__row">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(value)}</strong>
        </div>
    `).join("");
};

const loadSession = async () => {
    const response = await fetch("php/sesion.php");
    const result = await response.json();
    currentUser = result.autenticado ? result.usuario : null;
    await loadMyBookings();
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
        throw new Error(result.mensaje || result.message || "No se pudo completar la accion.");
    }

    return result;
};

const confirmReservation = async () => {
    hideAlert();

    if (!currentUser) {
        showAlert("Debes iniciar sesion para confirmar la reserva.");

        if (typeof window.openAuthModal === "function") {
            window.openAuthModal("loginModal", confirmButton);
        }

        return;
    }

    if (!selectedService || !selectedSlot) {
        showAlert("Selecciona servicio, fecha y hora.");
        return;
    }

    confirmButton.disabled = true;
    confirmButton.textContent = "Guardando...";

    try {
        const result = await requestJson("php/crear_reserva.php", {
            method: "POST",
            body: JSON.stringify({
                servicio_id: selectedService.id,
                fecha_hora: selectedSlot,
            }),
        });

        showAlert(result.mensaje || "Reserva creada correctamente.", "success");
        selectedSlot = null;
        await loadAvailability();
        await loadMyBookings();
    } catch (error) {
        showAlert(error.message);
        updateSummary();
    } finally {
        confirmButton.textContent = "Confirmar reserva";
        updateSummary();
    }
};

const renderMyBookings = (bookings) => {
    if (!currentUser) {
        bookingsBox.innerHTML = '<p class="reservation-muted">Inicia sesion para ver tus reservas.</p>';
        return;
    }

    if (bookings.length === 0) {
        bookingsBox.innerHTML = '<p class="reservation-muted">Todavia no tienes reservas.</p>';
        return;
    }

    bookingsBox.innerHTML = bookings.map((booking) => `
        <article class="my-booking">
            <div>
                <h3>${escapeHtml(booking.servicio.nombre)}</h3>
                <p>${escapeHtml(booking.servicio.categoria)} · ${formatPrice(booking.servicio.precio)} EUR · ${escapeHtml(booking.servicio.duracion_minutos)} min</p>
            </div>
            <div>
                <strong>${escapeHtml(formatDateTime(booking.fecha_hora))}</strong>
                <span class="my-booking__status my-booking__status--${escapeHtml(booking.estado)}">${escapeHtml(booking.estado)}</span>
            </div>
        </article>
    `).join("");
};

const loadMyBookings = async () => {
    if (!bookingsBox) {
        return;
    }

    if (!currentUser) {
        renderMyBookings([]);
        return;
    }

    bookingsBox.innerHTML = '<p class="reservation-muted">Cargando tus reservas...</p>';

    try {
        const response = await fetch("php/mis_reservas.php");
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.mensaje || "No se pudieron cargar tus reservas.");
        }

        renderMyBookings(result);
    } catch (error) {
        bookingsBox.innerHTML = `<p class="reservation-muted">${escapeHtml(error.message)}</p>`;
    }
};

categoryButtons.forEach((button) => {
    button.addEventListener("click", () => {
        selectedService = null;
        selectedSlot = null;
        renderSelectedService();
        setCategory(button.dataset.categoryOption);
    });
});

servicesBox.addEventListener("click", (event) => {
    const button = event.target.closest("[data-reservation-service]");

    if (!button) {
        return;
    }

    const service = services.find((item) => String(item.id) === String(button.dataset.reservationService));

    if (service) {
        selectService(service);
    }
});

slotsBox.addEventListener("click", (event) => {
    const button = event.target.closest("[data-slot]");

    if (!button) {
        return;
    }

    selectedSlot = button.dataset.slot;
    slotsBox.querySelectorAll("[data-slot]").forEach((slotButton) => {
        slotButton.classList.toggle("is-selected", slotButton === button);
    });
    updateSummary();
});

dateInput.addEventListener("change", loadAvailability);
confirmButton.addEventListener("click", confirmReservation);

const originalSetAuthenticatedUser = window.setAuthenticatedUser;
window.setAuthenticatedUser = (usuario) => {
    if (typeof originalSetAuthenticatedUser === "function") {
        originalSetAuthenticatedUser(usuario);
    }

    currentUser = usuario || null;
    loadMyBookings();
};

setMinDate();
renderSelectedService();
loadServices().catch((error) => {
    servicesBox.innerHTML = `<p class="reservation-muted">${escapeHtml(error.message)}</p>`;
});
loadSession().catch(() => {
    currentUser = null;
    renderMyBookings([]);
});
})();


