// Carga los servicios desde PHP y los muestra como tarjetas
const grid   = document.getElementById('grid');
const estado = document.getElementById('estado');

async function cargarServicios(tipo) {
    // Limpiar tarjetas anteriores
    grid.innerHTML = '<p id="estado">Cargando servicios…</p>';

    const url = tipo ? 'php/obtener_servicios.php?tipo=' + tipo : 'php/obtener_servicios.php';

    try {
        const res = await fetch(url);
        const servicios = await res.json();

        grid.innerHTML = '';

        if (servicios.length === 0) {
            grid.innerHTML = '<p id="estado">No hay servicios en esta categoría.</p>';
            return;
        }

        servicios.forEach(function(s) {
            const card = document.createElement('div');
            card.className = 'card';

            const etiqueta = s.tipoServicio === 'peluqueria' ? 'Peluquería' : 'Estética';
            const precio = parseFloat(s.precio).toFixed(2).replace('.', ',');

            card.innerHTML =
                '<span class="card-badge ' + s.tipoServicio + '">' + etiqueta + '</span>' +
                '<h3>' + s.nombre + '</h3>' +
                '<p>' + (s.descripcion || 'Sin descripción.') + '</p>' +
                '<div class="card-pie">' +
                    '<span class="card-precio">' + precio + ' €</span>' +
                    '<span class="card-duracion">' + s.duracion_minutos + ' min</span>' +
                '</div>';

            grid.appendChild(card);
        });

    } catch (err) {
        grid.innerHTML = '<p id="estado">No se pudieron cargar los servicios.</p>';
    }
}

// Filtros
document.querySelectorAll('.filtro').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filtro').forEach(function(b) { b.classList.remove('activo'); });
        btn.classList.add('activo');
        cargarServicios(btn.dataset.tipo);
    });
});

// Cargar al inicio
cargarServicios('');
