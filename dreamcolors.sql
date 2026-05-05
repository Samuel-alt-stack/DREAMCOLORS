-- Crear base de datos y tabla para Dream Colors
CREATE DATABASE IF NOT EXISTS `dreamcolors`
USE `dreamcolors`;

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `telefono` VARCHAR(20),
    `rol` ENUM('cliente', 'admin') DEFAULT 'cliente',
    `penalizaciones` INT DEFAULT 0	

);

CREATE TABLE IF NOT EXISTS `servicios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(255) NOT NULL,
    `descripcion` TEXT,
    `precio` DECIMAL(6, 2) NOT NULL,
    `duracion_minutos` INT NOT NULL,
    `tipoServicio` ENUM( 'estetica', 'peluqueria') NOT NULL,
    `reservas` INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS `reservas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `servicio_id` INT NOT NULL,
    `fecha_hora` DATETIME NOT NULL,
    `estado` ENUM('pendiente', 'confirmada', 'cancelada') DEFAULT 'pendiente',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);


CREATE TABLE IF NOT EXISTS `tipo_servicios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `categoria` ENUM('estetica', 'peluqueria') NOT NULL
);



CREATE TABLE IF NOT EXISTS `bonos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `titulo` VARCHAR(55) NOT NULL,
    `descripcion` TEXT,	
    `fecha_inicio` DATE NOT NULL,
    `fecha_fin` DATE NOT NULL, 
    `descuento` DECIMAL(5, 2) NOT NULL
    `activa` BOOLEAN DEFAULT TRUE
    `tipo_bono` ENUM('estetica', 'peluqueria') NOT NULL

);

CREATE TABLE IF NOT EXISTS `promociones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `titulo` VARCHAR(255) NOT NULL,	
    `descripcion` TEXT,
    `fecha_inicio` DATE NOT NULL,
    `fecha_fin` DATE NOT NULL,
    `descuento` DECIMAL(5, 2) NOT NULL,
    `activa` BOOLEAN DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS `horarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `horario_inicio` TIME NOT NULL,
    `horario_fin` TIME NOT NULL,
    `dia_semana` ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado') NOT NULL,

);


CREATE TABLE IF NOT EXISTS `opiniones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `fecha_inicio` DATE NOT NULL,
    `fecha_fin` DATE NOT NULL,
    `tipo_servicio` ENUM('estetica', 'peluqueria') NOT NULL,
);




