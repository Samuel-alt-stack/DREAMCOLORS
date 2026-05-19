-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 08, 2026 at 01:17 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dreamcolors`
--

CREATE DATABASE IF NOT EXISTS `dreamcolors` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `dreamcolors`;

-- --------------------------------------------------------

--
-- Table structure for table `bonos`
--

CREATE TABLE `bonos` (
  `id` int(11) NOT NULL,
  `titulo` varchar(55) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `precio` decimal(6,2) NOT NULL,
  `activa` tinyint(1) DEFAULT 1,
  `tipo_bono` enum('estetica','peluqueria') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bonos`
--

INSERT INTO `bonos` (`id`, `titulo`, `descripcion`, `fecha_inicio`, `fecha_fin`, `precio`, `activa`, `tipo_bono`) VALUES
(1, '4 peinados', 'Un peinado por semana', '2026-01-01', '2026-12-31', 45.00, 1, 'peluqueria'),
(2, 'Color + 4 peinados', 'Incluye color y cuatro peinados', '2026-01-01', '2026-12-31', 65.00, 1, 'peluqueria'),
(3, 'Mechas + 4 peinados', 'Incluye mechas tradicionales o babylight y cuatro peinados', '2026-01-01', '2026-12-31', 80.00, 1, 'peluqueria'),
(4, 'Balayage + 4 peinados', 'Incluye balayage con matiz y cuatro peinados', '2026-01-01', '2026-12-31', 120.00, 1, 'peluqueria');

-- --------------------------------------------------------

--
-- Table structure for table `horarios`
--

CREATE TABLE `horarios` (
  `id` int(11) NOT NULL,
  `horario_inicio` time NOT NULL,
  `horario_fin` time NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `horarios`
--

INSERT INTO `horarios` (`id`, `horario_inicio`, `horario_fin`, `dia_semana`) VALUES
(1, '09:00:00', '14:00:00', 'Lunes'),
(2, '09:00:00', '14:00:00', 'Martes'),
(3, '09:00:00', '14:00:00', 'Miércoles'),
(4, '09:00:00', '14:00:00', 'Jueves'),
(5, '09:00:00', '14:00:00', 'Viernes'),
(6, '09:00:00', '14:00:00', 'Sábado');

-- --------------------------------------------------------

--
-- Table structure for table `opiniones`
--

CREATE TABLE `opiniones` (
  `id` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `tipo_servicio` enum('estetica','peluqueria') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `promociones`
--

CREATE TABLE `promociones` (
  `id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `precio_promocion` decimal(6,2) NOT NULL,
  `activa` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `promociones`
--

INSERT INTO `promociones` (`id`, `titulo`, `descripcion`, `fecha_inicio`, `fecha_fin`, `precio_promocion`, `activa`) VALUES
(1, 'Promoción lunes queratina', 'Tratamiento de queratina en promoción los lunes', '2026-01-01', '2026-12-31', 100.00, 1),
(2, 'Promoción miércoles botox', 'Botox capilar en promoción los miércoles', '2026-01-01', '2026-12-31', 48.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `reservas`
--

CREATE TABLE `reservas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `servicio_id` int(11) NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `estado` enum('pendiente','confirmada','cancelada') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `servicios`
--

CREATE TABLE `servicios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(6,2) NOT NULL,
  `duracion_minutos` int(11) NOT NULL,
  `tipoServicio` int(11) NOT NULL,
  `reservas` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `servicios`
--

INSERT INTO `servicios` (`id`, `nombre`, `descripcion`, `precio`, `duracion_minutos`, `tipoServicio`, `reservas`) VALUES
(1, 'Peinado corto o normal', 'Incluye lavado y acondicionamiento', 15.00, 45, 1, 0),
(2, 'Peinado XXL', 'Incluye lavado y acondicionamiento', 18.00, 60, 1, 0),
(3, 'Peinar con difusor', 'Difusor bien trabajado', 8.00, 30, 1, 0),
(4, 'Color', 'Servicio de coloración', 28.00, 90, 1, 0),
(5, 'Mechas con matiz o color', 'Mechas con matiz o color', 50.00, 150, 1, 0),
(6, 'Balayage y peinar', 'Balayage completo con peinado', 90.00, 240, 1, 0),
(7, 'Cortar mujer', 'Corte de cabello mujer', 17.00, 45, 1, 0),
(8, 'Cortar hombre', 'Corte de cabello hombre', 15.00, 30, 1, 0),
(9, 'Cortar niños hasta 10 años', 'Corte infantil', 10.00, 30, 1, 0),
(10, 'Moldeado', 'Moldeado capilar', 45.00, 120, 1, 0),
(11, 'Tratamiento de queratina', 'Tratamiento capilar queratina', 120.00, 180, 1, 0),
(12, 'Tratamiento de botox capilar', 'Botox para cabello', 60.00, 120, 1, 0),
(13, 'Depilación labio superior o cejas', 'Depilación facial', 3.00, 15, 2, 0),
(14, 'Primera puesta pestañas 1D/2D/3D', 'Extensiones de pestañas', 45.00, 120, 2, 0),
(15, 'Primera puesta efecto Kardashian', 'Pestañas efecto Kardashian', 60.00, 150, 2, 0),
(16, 'Relleno pestañas 1D/2D/3D', 'Relleno extensiones pestañas', 30.00, 90, 2, 0),
(17, 'Relleno efecto Kardashian', 'Relleno efecto Kardashian', 45.00, 120, 2, 0),
(18, 'Manicura semipermanente', 'Manicura semipermanente', 15.00, 60, 2, 0),
(19, 'Manicura rubber', 'Manicura rubber', 22.00, 75, 2, 0),
(20, 'Acrílico o gel (primera puesta)', 'Uñas acrílicas o gel', 29.50, 120, 2, 0),
(21, 'Relleno acrílico o gel', 'Relleno uñas', 22.00, 90, 2, 0),
(22, 'Pack manos y pies semipermanente', 'Pack completo manos y pies', 29.50, 120, 2, 0);

-- --------------------------------------------------------

--
-- Table structure for table `tipo_servicios`
--

CREATE TABLE `tipo_servicios` (
  `id` int(11) NOT NULL,
  `categoria` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tipo_servicios`
--

INSERT INTO `tipo_servicios` (`id`, `categoria`) VALUES
(1, 'peluqueria'),
(2, 'estetica');

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `apellido` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `rol` enum('cliente','admin') DEFAULT 'cliente',
  `penalizaciones` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellido`, `email`, `password`, `telefono`, `rol`, `penalizaciones`) VALUES
(1, 'Admin', 'DreamColors', 'admin@dreamcolors.local', '$2y$12$A8JaUazA59NVXI577cop8.2L3EAoKNxNklo9U6cAQGQntQLkWd27y', '000000000', 'admin', 0),
(2, 'Alejandro', 'Piacquadio', 'apiacquadiol@gmail.com', '$2y$10$63T8AnraLSLj7pvBVu71o.L/SBuGSJtB4LYvXaZbGyE/SsUSkLg7m', '610838491', 'cliente', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bonos`
--
ALTER TABLE `bonos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `horarios`
--
ALTER TABLE `horarios`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `opiniones`
--
ALTER TABLE `opiniones`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `promociones`
--
ALTER TABLE `promociones`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `servicio_id` (`servicio_id`);

--
-- Indexes for table `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tipoServicio` (`tipoServicio`);

--
-- Indexes for table `tipo_servicios`
--
ALTER TABLE `tipo_servicios`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `tipo_servicios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bonos`
--
ALTER TABLE `bonos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `horarios`
--
ALTER TABLE `horarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `opiniones`
--
ALTER TABLE `opiniones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `promociones`
--
ALTER TABLE `promociones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--
ALTER TABLE `servicios`
  ADD CONSTRAINT `servicios_ibfk_1`
  FOREIGN KEY (`tipoServicio`)
  REFERENCES `tipo_servicios` (`id`)
  ON UPDATE CASCADE
  ON DELETE RESTRICT;
--
-- Constraints for table `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`servicio_id`) REFERENCES `servicios` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
