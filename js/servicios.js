(function () {
const servicesGrid = document.querySelector("[data-services-grid]");
const serviceCategory = document.body.dataset.serviceCategory || "";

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

const renderService = (service) => {
    const price = formatPrice(service.precio);
    const description = service.descripcion || "Sin descripcion.";

    return `
        <a class="service-card" href="reservar.html?servicio_id=${encodeURIComponent(service.id)}" data-service-id="${escapeHtml(service.id)}">
            <span class="service-card__meta">
                <span>${escapeHtml(service.categoria)}</span>
                <span>${escapeHtml(service.duracion_minutos)} min</span>
            </span>
            <span>
                <h2 class="service-card__title">${escapeHtml(service.nombre)}</h2>
                <p class="service-card__description">${escapeHtml(description)}</p>
            </span>
            <span class="service-card__footer">
                <span class="service-card__price">${price} EUR</span>
                <span class="service-card__duration">Reservar</span>
            </span>
        </a>
    `;
};

const loadServices = async () => {
    if (!servicesGrid || !serviceCategory) {
        return;
    }

    servicesGrid.innerHTML = '<p class="services-empty">Cargando servicios...</p>';

    try {
        const response = await fetch(`php/obtener_servicios.php?tipo=${encodeURIComponent(serviceCategory)}`);
        const services = await response.json();

        if (!response.ok) {
            throw new Error(services.mensaje || "No se pudieron cargar los servicios.");
        }

        if (services.length === 0) {
            servicesGrid.innerHTML = '<p class="services-empty">No hay servicios disponibles en esta categoria.</p>';
            return;
        }

        servicesGrid.innerHTML = services.map(renderService).join("");
    } catch (error) {
        servicesGrid.innerHTML = '<p class="services-empty">No se pudieron cargar los servicios.</p>';
    }
};

loadServices();
})();
