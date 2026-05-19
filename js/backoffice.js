const app = document.querySelector("[data-admin-app]");
const blocked = document.querySelector("[data-admin-blocked]");
const tabButtons = document.querySelectorAll("[data-admin-tab]");
const adminSections = document.querySelectorAll("[data-admin-section]");
const tableBody = document.querySelector("[data-services-table]");
const countLabel = document.querySelector("[data-services-count]");
const alertBox = document.querySelector("[data-alert]");
const formCard = document.querySelector("[data-form-card]");
const formTitle = document.querySelector("[data-form-title]");
const serviceForm = document.querySelector("[data-service-form]");
const newServiceButton = document.querySelector("[data-new-service]");
const cancelFormButton = document.querySelector("[data-cancel-form]");
const logoutButton = document.querySelector("[data-logout-button]");
const scheduleCreateForm = document.querySelector("[data-schedule-create-form]");
const scheduleList = document.querySelector("[data-schedule-list]");
const scheduleStatus = document.querySelector("[data-schedule-status]");


let services = [];
let schedules = [];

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

const escapeHtml = (value) => {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
};

const toTimeInputValue = (value) => {
    return String(value || "").slice(0, 5);
};

const activateSection = (sectionName) => {
    tabButtons.forEach((button) => {
        button.classList.toggle("is-active", button.dataset.adminTab === sectionName);
    });

    adminSections.forEach((section) => {
        section.hidden = section.dataset.adminSection !== sectionName;
    });

    hideAlert();
    closeForm();
};

const renderServices = () => {
    countLabel.textContent = `${services.length} servicios`;

    if (services.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7">No hay servicios.</td></tr>';
        return;
    }

    tableBody.innerHTML = services.map((service) => {
        const description = service.descripcion || "";
        const shortDescription = description.length > 54 ? `${description.slice(0, 54)}...` : description;
        const category = service.categoria || "";
        const categoryLabel = category === "peluqueria" ? "Peluqueria" : "Estetica";

        return `
            <tr>
                <td>${escapeHtml(service.id)}</td>
                <td>${escapeHtml(service.nombre)}</td>
                <td>${escapeHtml(shortDescription)}</td>
                <td>${formatPrice(service.precio)}</td>
                <td>${escapeHtml(service.duracion_minutos)} min</td>
                <td><span class="badge badge-${escapeHtml(category)}">${categoryLabel}</span></td>
                <td>
                    <div class="row-actions">
                        <button class="btn btn-gray" type="button" data-edit-service="${service.id}">Editar</button>
                        <button class="btn btn-red" type="button" data-delete-service="${service.id}">Borrar</button>
                    </div>
                </td>
            </tr>
        `;
    }).join("");
};

const loadServices = async () => {
    const response = await fetch("php/obtener_servicios.php");
    services = await response.json();
    renderServices();
};

const renderSchedules = () => {
    if (!scheduleList || !scheduleStatus) {
        return;
    }

    if (schedules.length === 0) {
        scheduleStatus.textContent = "No hay horarios creados en la base de datos.";
        scheduleList.innerHTML = "";
        return;
    }

    scheduleStatus.textContent = `${schedules.length} dias configurados`;
    scheduleList.innerHTML = schedules.map((schedule) => `
        <form class="schedule-row" data-schedule-form="${escapeHtml(schedule.id)}">
            <strong>${escapeHtml(schedule.dia_semana)}</strong>
            <label>
                <span>Apertura</span>
                <input type="time" name="horario_inicio" value="${escapeHtml(toTimeInputValue(schedule.horario_inicio))}" required>
            </label>
            <label>
                <span>Cierre</span>
                <input type="time" name="horario_fin" value="${escapeHtml(toTimeInputValue(schedule.horario_fin))}" required>
            </label>
            <div class="schedule-actions">
                <button class="btn btn-gold" type="submit">Guardar</button>
                <button class="btn btn-red" type="button" data-delete-schedule="${escapeHtml(schedule.id)}">Borrar</button>
            </div>
        </form>
    `).join("");
};

const loadSchedules = async () => {
    if (!scheduleStatus) {
        return;
    }

    scheduleStatus.textContent = "Cargando horarios...";

    const response = await fetch("admin/horarios/");
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.mensaje || "No se pudieron cargar los horarios.");
    }

    schedules = result;
    renderSchedules();
};

const saveSchedule = async (form) => {
    const id = form.dataset.scheduleForm;
    const horarioInicio = form.elements.horario_inicio.value;
    const horarioFin = form.elements.horario_fin.value;

    const result = await requestJson(`admin/horarios/actualizar.php?id=${id}`, {
        method: "PUT",
        body: JSON.stringify({
            horario_inicio: `${horarioInicio}:00`,
            horario_fin: `${horarioFin}:00`,
        }),
    });

    showAlert(result.mensaje, "success");
    await loadSchedules();
};

const createSchedule = async () => {
    const result = await requestJson("admin/horarios/crear.php", {
        method: "POST",
        body: JSON.stringify({
            dia_semana: scheduleCreateForm.elements.dia_semana.value,
            horario_inicio: `${scheduleCreateForm.elements.horario_inicio.value}:00`,
            horario_fin: `${scheduleCreateForm.elements.horario_fin.value}:00`,
        }),
    });

    showAlert(result.mensaje, "success");
    scheduleCreateForm.reset();
    await loadSchedules();
};

const deleteSchedule = async (id) => {
    const result = await requestJson(`admin/horarios/borrar.php?id=${id}`, {
        method: "DELETE",
    });

    showAlert(result.mensaje, "success");
    await loadSchedules();
};

const openForm = (service = null) => {
    hideAlert();
    serviceForm.reset();
    formCard.hidden = false;
    const fields = serviceForm.elements;

    if (!service) {
        formTitle.textContent = "Anadir servicio";
        fields.id.value = "";
        return;
    }

    formTitle.textContent = "Editar servicio";
    fields.id.value = service.id;
    fields.nombre.value = service.nombre;
    fields.descripcion.value = service.descripcion || "";
    fields.precio.value = service.precio;
    fields.duracion_minutos.value = service.duracion_minutos;
    fields.tipoServicio.value = service.categoria;
};

const closeForm = () => {
    formCard.hidden = true;
    serviceForm.reset();
};

const requestService = async (url, formData) => {
    const response = await fetch(url, {
        method: "POST",
        body: formData,
    });
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.mensaje || "No se pudo completar la accion.");
    }

    return result;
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

const verifyAdmin = async () => {
    const response = await fetch("php/sesion.php");
    const result = await response.json();
    return result.autenticado && result.usuario && result.usuario.rol === "admin";
};

tabButtons.forEach((button) => {
    button.addEventListener("click", () => activateSection(button.dataset.adminTab));
});

newServiceButton.addEventListener("click", () => openForm());
cancelFormButton.addEventListener("click", closeForm);

serviceForm.addEventListener("submit", async (event) => {
    event.preventDefault();

    const formData = new FormData(serviceForm);
    const isEditing = Boolean(formData.get("id"));
    const url = isEditing ? "php/modificar_servicio.php" : "php/anadir_servicio.php";

    try {
        const result = await requestService(url, formData);
        showAlert(result.mensaje, "success");
        closeForm();
        await loadServices();
    } catch (error) {
        showAlert(error.message);
    }
});

tableBody.addEventListener("click", async (event) => {
    const editButton = event.target.closest("[data-edit-service]");
    const deleteButton = event.target.closest("[data-delete-service]");

    if (editButton) {
        const service = services.find((item) => item.id === editButton.dataset.editService);

        if (service) {
            openForm(service);
        }
    }

    if (deleteButton) {
        const service = services.find((item) => item.id === deleteButton.dataset.deleteService);

        if (!service || !confirm(`Seguro que quieres eliminar "${service.nombre}"?`)) {
            return;
        }

        const formData = new FormData();
        formData.append("id", service.id);

        try {
            const result = await requestService("php/borrar_servicio.php", formData);
            showAlert(result.mensaje, "success");
            await loadServices();
        } catch (error) {
            showAlert(error.message);
        }
    }
});

if (scheduleList) {
    scheduleList.addEventListener("submit", async (event) => {
        const form = event.target.closest("[data-schedule-form]");

        if (!form) {
            return;
        }

        event.preventDefault();
        hideAlert();

        try {
            await saveSchedule(form);
        } catch (error) {
            showAlert(error.message);
        }
    });

    scheduleList.addEventListener("click", async (event) => {
        const deleteButton = event.target.closest("[data-delete-schedule]");

        if (!deleteButton) {
            return;
        }

        const id = deleteButton.dataset.deleteSchedule;
        const schedule = schedules.find((item) => String(item.id) === String(id));
        const label = schedule ? schedule.dia_semana : "este horario";

        if (!confirm(`Seguro que quieres borrar el horario de ${label}?`)) {
            return;
        }

        hideAlert();

        try {
            await deleteSchedule(id);
        } catch (error) {
            showAlert(error.message);
        }
    });
}

if (scheduleCreateForm) {
    scheduleCreateForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        hideAlert();

        try {
            await createSchedule();
        } catch (error) {
            showAlert(error.message);
        }
    });
}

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
        try {
            await loadServices();
        } catch (error) {
            showAlert(error.message);
        }

        try {
            await loadSchedules();
        } catch (error) {
            if (scheduleStatus) {
                scheduleStatus.textContent = error.message;
            }
            showAlert(error.message);
        }
    } catch (error) {
        blocked.hidden = false;
    }
})();
