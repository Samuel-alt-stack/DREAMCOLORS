(function () {
const grid = document.querySelector("[data-offers-grid]");
const offerType = document.body.dataset.offerType || "";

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
    if (!value) {
        return "";
    }

    const [year, month, day] = value.split("-");
    return `${day}/${month}/${year}`;
};

const getEndpoint = () => {
    return offerType === "bonos" ? "php/obtener_bonos.php" : "php/obtener_promociones.php";
};

const getPrice = (item) => {
    return item.precio_promocion ?? item.precio;
};

const renderOffer = (item) => {
    const price = formatPrice(getPrice(item));
    const description = item.descripcion || "Sin descripcion.";
    const dateRange = item.fecha_inicio && item.fecha_fin
        ? `${formatDate(item.fecha_inicio)} - ${formatDate(item.fecha_fin)}`
        : "";

    return `
        <a class="service-card" href="#" data-offer-id="${escapeHtml(item.id)}">
            <span class="service-card__meta">
                <span>${escapeHtml(offerType === "bonos" ? "Bono" : "Promocion")}</span>
                <span>${escapeHtml(dateRange)}</span>
            </span>
            <span>
                <h2 class="service-card__title">${escapeHtml(item.titulo)}</h2>
                <p class="service-card__description">${escapeHtml(description)}</p>
            </span>
            <span class="service-card__footer">
                <span class="service-card__price">${price} EUR</span>
                <span class="service-card__duration">Ver detalle</span>
            </span>
        </a>
    `;
};

const loadOffers = async () => {
    if (!grid || !offerType) {
        return;
    }

    grid.innerHTML = '<p class="services-empty">Cargando...</p>';

    try {
        const response = await fetch(getEndpoint());
        const items = await response.json();

        if (!response.ok) {
            throw new Error("No se pudo cargar el contenido.");
        }

        if (items.length === 0) {
            grid.innerHTML = '<p class="services-empty">No hay contenido disponible.</p>';
            return;
        }

        grid.innerHTML = items.map(renderOffer).join("");
    } catch (error) {
        grid.innerHTML = '<p class="services-empty">No se pudo cargar el contenido.</p>';
    }
};

if (grid) {
    grid.addEventListener("click", (event) => {
        const offerLink = event.target.closest("[data-offer-id]");

        if (offerLink) {
            event.preventDefault();
        }
    });
}

loadOffers();
})();
