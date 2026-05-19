CREATE DATABASE IF NOT EXISTS dreamcolors;
USE dreamcolors;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    apellido VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    rol ENUM('cliente', 'admin') DEFAULT 'cliente',
    penalizaciones INT DEFAULT 0	

);

CREATE TABLE IF NOT EXISTS servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(6, 2) NOT NULL,
    duracion_minutos INT NOT NULL,
    tipoServicio INT NOT NULL,
    reservas INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    servicio_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    estado ENUM('pendiente', 'confirmada', 'cancelada') DEFAULT 'pendiente',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);


CREATE TABLE IF NOT EXISTS tipo_servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria ENUM('estetica', 'peluqueria') NOT NULL
);



CREATE TABLE IF NOT EXISTS bonos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(55) NOT NULL,
    descripcion TEXT,	
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL, 
    precio DECIMAL(6, 2) NOT NULL,
    activa BOOLEAN DEFAULT TRUE,
    tipo_bono ENUM('estetica', 'peluqueria') NOT NULL
);

CREATE TABLE IF NOT EXISTS promociones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,	
    descripcion TEXT,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    precio_promocion DECIMAL(6, 2) NOT NULL,
    activa BOOLEAN DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS horarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    horario_inicio TIME NOT NULL,
    horario_fin TIME NOT NULL,
    dia_semana ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado') NOT NULL
);


CREATE TABLE IF NOT EXISTS opiniones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    tipo_servicio ENUM('estetica', 'peluqueria') NOT NULL
);

INSERT INTO tipo_servicios (id, categoria) VALUES
(1, 'peluqueria'),
(2, 'estetica')
ON DUPLICATE KEY UPDATE categoria = VALUES(categoria);

INSERT INTO usuarios (id, nombre, apellido, email, password, telefono, rol, penalizaciones) VALUES
(1, 'Admin', 'DreamColors', 'admin@dreamcolors.local', '$2y$12$A8JaUazA59NVXI577cop8.2L3EAoKNxNklo9U6cAQGQntQLkWd27y', '000000000', 'admin', 0)
ON DUPLICATE KEY UPDATE rol = VALUES(rol);

INSERT INTO horarios (id, horario_inicio, horario_fin, dia_semana) VALUES
(1, '09:00:00', '14:00:00', 'Lunes'),
(2, '09:00:00', '14:00:00', 'Martes'),
(3, '09:00:00', '14:00:00', 'Miércoles'),
(4, '09:00:00', '14:00:00', 'Jueves'),
(5, '09:00:00', '14:00:00', 'Viernes'),
(6, '09:00:00', '14:00:00', 'Sábado')
ON DUPLICATE KEY UPDATE
    horario_inicio = VALUES(horario_inicio),
    horario_fin = VALUES(horario_fin),
    dia_semana = VALUES(dia_semana);

ALTER TABLE servicios
    ADD INDEX IF NOT EXISTS idx_servicios_tipoServicio (tipoServicio);

ALTER TABLE servicios
    ADD CONSTRAINT servicios_ibfk_1
    FOREIGN KEY (tipoServicio) REFERENCES tipo_servicios(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT;



