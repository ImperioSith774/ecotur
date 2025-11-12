-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 12-11-2025 a las 22:21:01
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `choco_ecotur`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_CrearReserva` (IN `_id_turista` BIGINT UNSIGNED, IN `_id_servicio` BIGINT UNSIGNED, IN `_fecha_servicio` DATE, IN `_mensaje_turista` TEXT, OUT `_resultado` VARCHAR(255))   BEGIN
    DECLARE _operador_validado BOOLEAN;
    DECLARE _id_perfil_operador BIGINT UNSIGNED;

    -- 1. Verificar que la fecha del servicio no sea en el pasado
    IF _fecha_servicio < CURDATE() THEN
        SET _resultado = 'ERROR: No puedes reservar en una fecha que ya pasó.';
    ELSE
        -- 2. Obtener el perfil del operador para este servicio
        SELECT p.id_perfil, p.validado INTO _id_perfil_operador, _operador_validado
        FROM Servicios s
        JOIN Perfiles_Operador p ON s.id_operador = p.id_perfil
        WHERE s.id_servicio = _id_servicio;
        
        -- 3. Verificar si el operador está validado
        IF _operador_validado = FALSE THEN
            SET _resultado = 'ERROR: No puedes reservar con un operador que aún no ha sido validado.';
        ELSE
            -- 4. ¡Todo en orden! Crear la reserva
            INSERT INTO Reservas (id_turista, id_servicio, fecha_servicio, mensaje_turista, estado)
            VALUES (_id_turista, _id_servicio, _fecha_servicio, _mensaje_turista, 'Pendiente');
            
            SET _resultado = 'EXITO: Reserva creada. Esperando aprobación del operador.';
        END IF;
    END IF;
    
    SELECT _resultado;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_CrearServicio` (IN `_id_perfil_operador` BIGINT UNSIGNED, IN `_titulo` VARCHAR(255), IN `_descripcion` TEXT, IN `_tipo_actividad` VARCHAR(50), IN `_precio_estimado` VARCHAR(100), OUT `_resultado` VARCHAR(255))   BEGIN
    DECLARE _operador_validado BOOLEAN;

    -- 1. Verificar si el operador está validado
    SELECT validado INTO _operador_validado
    FROM Perfiles_Operador
    WHERE id_perfil = _id_perfil_operador;
    
    IF _operador_validado = FALSE THEN
        SET _resultado = 'ERROR: Tu perfil debe ser validado por un admin antes de poder crear servicios.';
    ELSE
        -- 2. Crear el servicio
        INSERT INTO Servicios (id_operador, titulo_servicio, descripcion_detallada, tipo_actividad, precio_estimado)
        VALUES (_id_perfil_operador, _titulo, _descripcion, _tipo_actividad, _precio_estimado);
        
        SET _resultado = 'EXITO: Servicio creado correctamente.';
    END IF;
    
    SELECT _resultado;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_Gestionar_Reserva` (IN `_id_reserva` INT, IN `_id_perfil_operador` BIGINT UNSIGNED, IN `_nuevo_estado` VARCHAR(50), OUT `_resultado` VARCHAR(255))   BEGIN
    DECLARE _id_operador_servicio BIGINT UNSIGNED;
    SET _id_operador_servicio = 0;

    -- 1. Verificar que el operador que llama es el dueño del servicio
    SELECT s.id_operador INTO _id_operador_servicio
    FROM Reservas r
    JOIN Servicios s ON r.id_servicio = s.id_servicio
    WHERE r.id_reserva = _id_reserva;

    -- 2. Si el operador no es el dueño, rechazar la acción
    IF _id_operador_servicio != _id_perfil_operador THEN
        SET _resultado = 'ERROR: No tiene permiso para modificar esta reserva.';
    ELSE
        -- 3. Si todo está bien, actualizar la reserva
        UPDATE Reservas
        SET estado = _nuevo_estado
        WHERE id_reserva = _id_reserva;
        
        SET _resultado = CONCAT('Reserva ', _id_reserva, ' actualizada a: ', _nuevo_estado);
    END IF;
    
    -- Devolver el resultado
    SELECT _resultado;
    
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_InsertMessage` (IN `message` VARCHAR(300), IN `id_turista` BIGINT, IN `id_operador` BIGINT)   INSERT INTO mensajes (id_usuario, id_operador, mensaje) values (id_turista, id_operador, message)$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_operadores`
--

CREATE TABLE `auditoria_operadores` (
  `id_auditoria` bigint(20) UNSIGNED NOT NULL,
  `id_perfil_afectado` bigint(20) UNSIGNED NOT NULL,
  `id_admin_modificador` bigint(20) UNSIGNED DEFAULT NULL,
  `estado_anterior` tinyint(1) DEFAULT NULL,
  `estado_nuevo` tinyint(1) DEFAULT NULL,
  `fecha_modificacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `auditoria_operadores`
--

INSERT INTO `auditoria_operadores` (`id_auditoria`, `id_perfil_afectado`, `id_admin_modificador`, `estado_anterior`, `estado_nuevo`, `fecha_modificacion`) VALUES
(1, 2, NULL, 0, 1, '2025-11-05 06:41:16'),
(4, 7, NULL, 1, 0, '2025-11-12 20:25:50'),
(5, 7, NULL, 0, 1, '2025-11-12 20:26:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes`
--

CREATE TABLE `mensajes` (
  `id_usuario` bigint(20) NOT NULL,
  `id_operador` bigint(20) NOT NULL,
  `mensaje` varchar(300) NOT NULL,
  `leido` tinyint(1) NOT NULL DEFAULT 0,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `id_mensaje` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mensajes`
--

INSERT INTO `mensajes` (`id_usuario`, `id_operador`, `mensaje`, `leido`, `fecha`, `id_mensaje`) VALUES
(5, 7, 'hola', 0, '2025-11-10 01:50:50', 7);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfiles_operador`
--

CREATE TABLE `perfiles_operador` (
  `id_perfil` bigint(20) UNSIGNED NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `municipio` varchar(100) NOT NULL,
  `descripcion_bio` text DEFAULT NULL,
  `telefono_contacto` varchar(20) DEFAULT NULL,
  `foto_url` varchar(255) DEFAULT NULL,
  `validado` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `perfiles_operador`
--

INSERT INTO `perfiles_operador` (`id_perfil`, `id_usuario`, `municipio`, `descripcion_bio`, `telefono_contacto`, `foto_url`, `validado`, `created_at`) VALUES
(2, 3, 'Quibdo', NULL, '3113564537', NULL, 1, '2025-11-05 01:40:00'),
(7, 4, 'Cartagena', NULL, '3115544771', NULL, 1, '2025-11-10 03:14:30');

--
-- Disparadores `perfiles_operador`
--
DELIMITER $$
CREATE TRIGGER `trg_Auditoria_Operador` AFTER UPDATE ON `perfiles_operador` FOR EACH ROW BEGIN
    -- En MySQL, se usa OLD.campo <> NEW.campo para comparar
    IF OLD.validado <> NEW.validado THEN
        INSERT INTO Auditoria_Operadores
            (id_perfil_afectado, estado_anterior, estado_nuevo)
        VALUES
            (NEW.id_perfil, OLD.validado, NEW.validado);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resenas`
--

CREATE TABLE `resenas` (
  `id_resena` bigint(20) UNSIGNED NOT NULL,
  `id_reserva` bigint(20) UNSIGNED NOT NULL,
  `calificacion` int(11) NOT NULL CHECK (`calificacion` >= 1 and `calificacion` <= 5),
  `comentario` text DEFAULT NULL,
  `fecha_resena` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `resenas`
--

INSERT INTO `resenas` (`id_resena`, `id_reserva`, `calificacion`, `comentario`, `fecha_resena`) VALUES
(1, 3, 5, 'muy buen servicio', '2025-11-05 22:29:24');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas`
--

CREATE TABLE `reservas` (
  `id_reserva` bigint(20) UNSIGNED NOT NULL,
  `id_turista` bigint(20) UNSIGNED NOT NULL,
  `id_servicio` bigint(20) UNSIGNED NOT NULL,
  `fecha_servicio` date NOT NULL,
  `estado` varchar(50) NOT NULL DEFAULT 'Pendiente' CHECK (`estado` in ('Pendiente','Confirmada','Rechazada','Completada')),
  `fecha_solicitud` timestamp NOT NULL DEFAULT current_timestamp(),
  `mensaje_turista` text DEFAULT NULL,
  `respuesta` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reservas`
--

INSERT INTO `reservas` (`id_reserva`, `id_turista`, `id_servicio`, `fecha_servicio`, `estado`, `fecha_solicitud`, `mensaje_turista`, `respuesta`) VALUES
(3, 5, 1, '2025-11-30', 'Confirmada', '2025-11-05 22:26:12', 'Quiero un lugar para descansar', ''),
(4, 5, 1, '2025-11-25', 'Rechazada', '2025-11-06 07:10:02', '', ''),
(5, 5, 1, '2025-11-27', 'Rechazada', '2025-11-06 07:33:57', '', ''),
(6, 5, 9, '2025-11-18', 'Completada', '2025-11-10 03:16:54', '', ''),
(7, 5, 9, '2025-11-30', 'Rechazada', '2025-11-10 05:17:47', '', ''),
(8, 5, 9, '2025-11-25', 'Rechazada', '2025-11-10 05:24:47', '', ''),
(9, 5, 9, '2025-11-26', 'Pendiente', '2025-11-10 05:28:01', 'hola', '');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios`
--

CREATE TABLE `servicios` (
  `id_servicio` bigint(20) UNSIGNED NOT NULL,
  `id_operador` bigint(20) UNSIGNED NOT NULL,
  `titulo_servicio` varchar(255) NOT NULL,
  `descripcion_detallada` text DEFAULT NULL,
  `tipo_actividad` varchar(50) DEFAULT NULL,
  `foto_portada_url` varchar(255) DEFAULT NULL,
  `precio_estimado` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `servicios`
--

INSERT INTO `servicios` (`id_servicio`, `id_operador`, `titulo_servicio`, `descripcion_detallada`, `tipo_actividad`, `foto_portada_url`, `precio_estimado`, `created_at`) VALUES
(1, 2, 'Apartamento en las terrazas', 'alojamiento para viajeros', 'Alojamiento', NULL, '150000', '2025-11-05 21:33:30'),
(9, 7, 'Avistamiento de ballenas', '12345678', 'Tour', NULL, '40000', '2025-11-10 03:15:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `nombre_completo` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `hash_password` varchar(255) NOT NULL,
  `rol` varchar(50) NOT NULL DEFAULT 'Turista' CHECK (`rol` in ('Turista','Operador','Admin')),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `intentos_fallidos` int(11) DEFAULT 0,
  `cuenta_bloqueada_hasta` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_completo`, `email`, `hash_password`, `rol`, `created_at`, `intentos_fallidos`, `cuenta_bloqueada_hasta`) VALUES
(3, 'Fer', 'san@gmail.com', '$2y$10$t6T9hnSLulM7WdS/D40MA.cgY7YPRLboB/B2vaLJhky4559V0WSx.', 'Operador', '2025-11-05 01:40:00', 0, NULL),
(4, 'Alex', 'alex@gmail.com', '$2y$10$2Hk/fbRd39eyOA6SUQobDOFeggZ7utYGHIzURVoVBZZ4YJvnjGStm', 'Operador', '2025-11-05 20:55:42', 0, NULL),
(5, 'Camilo', 'camilo@gmail.com', '12345678', 'Turista', '2025-11-05 22:24:46', 0, NULL),
(6, 'Anderson', 'anderson@gmail.com', '12345678', 'Admin', '2025-11-06 00:08:46', 0, NULL);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_admin_dashboard_stats`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_admin_dashboard_stats` (
`total_turistas` bigint(21)
,`total_operadores` bigint(21)
,`operadores_pendientes` bigint(21)
,`total_servicios` bigint(21)
,`reservas_pendientes` bigint(21)
,`total_resenas` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_resumen_operador`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_resumen_operador` (
`id_perfil` bigint(20) unsigned
,`descripcion_bio` text
,`telefono_contacto` varchar(20)
,`foto_url` varchar(255)
,`id_usuario` bigint(20) unsigned
,`nombre_completo` varchar(255)
,`email` varchar(100)
,`municipio` varchar(100)
,`validado` tinyint(1)
,`created_at` timestamp
,`total_servicios` bigint(21)
,`total_resenas` bigint(21)
,`calificacion_promedio` decimal(14,4)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_servicios_publicos`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_servicios_publicos` (
`id_servicio` bigint(20) unsigned
,`titulo_servicio` varchar(255)
,`descripcion_detallada` text
,`tipo_actividad` varchar(50)
,`foto_portada_url` varchar(255)
,`precio_estimado` varchar(100)
,`municipio` varchar(100)
,`nombre_operador` varchar(255)
,`id_operador` bigint(20) unsigned
,`foto_operador` varchar(255)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Estructura para la vista `v_admin_dashboard_stats`
--
DROP TABLE IF EXISTS `v_admin_dashboard_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_admin_dashboard_stats`  AS SELECT (select count(0) from `usuarios` where `usuarios`.`rol` = 'Turista') AS `total_turistas`, (select count(0) from `usuarios` where `usuarios`.`rol` = 'Operador') AS `total_operadores`, (select count(0) from `perfiles_operador` where `perfiles_operador`.`validado` = 0) AS `operadores_pendientes`, (select count(0) from `servicios`) AS `total_servicios`, (select count(0) from `reservas` where `reservas`.`estado` = 'Pendiente') AS `reservas_pendientes`, (select count(0) from `resenas`) AS `total_resenas` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_resumen_operador`
--
DROP TABLE IF EXISTS `v_resumen_operador`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_resumen_operador`  AS SELECT `p`.`id_perfil` AS `id_perfil`, `p`.`descripcion_bio` AS `descripcion_bio`, `p`.`telefono_contacto` AS `telefono_contacto`, `p`.`foto_url` AS `foto_url`, `p`.`id_usuario` AS `id_usuario`, `u`.`nombre_completo` AS `nombre_completo`, `u`.`email` AS `email`, `p`.`municipio` AS `municipio`, `p`.`validado` AS `validado`, `p`.`created_at` AS `created_at`, (select count(0) from `servicios` `s` where `s`.`id_operador` = `p`.`id_perfil`) AS `total_servicios`, (select count(0) from ((`resenas` `re` join `reservas` `r` on(`re`.`id_reserva` = `r`.`id_reserva`)) join `servicios` `s` on(`r`.`id_servicio` = `s`.`id_servicio`)) where `s`.`id_operador` = `p`.`id_perfil`) AS `total_resenas`, (select avg(`re`.`calificacion`) from ((`resenas` `re` join `reservas` `r` on(`re`.`id_reserva` = `r`.`id_reserva`)) join `servicios` `s` on(`r`.`id_servicio` = `s`.`id_servicio`)) where `s`.`id_operador` = `p`.`id_perfil`) AS `calificacion_promedio` FROM (`perfiles_operador` `p` join `usuarios` `u` on(`p`.`id_usuario` = `u`.`id_usuario`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_servicios_publicos`
--
DROP TABLE IF EXISTS `v_servicios_publicos`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_servicios_publicos`  AS SELECT `s`.`id_servicio` AS `id_servicio`, `s`.`titulo_servicio` AS `titulo_servicio`, `s`.`descripcion_detallada` AS `descripcion_detallada`, `s`.`tipo_actividad` AS `tipo_actividad`, `s`.`foto_portada_url` AS `foto_portada_url`, `s`.`precio_estimado` AS `precio_estimado`, `p`.`municipio` AS `municipio`, `u`.`nombre_completo` AS `nombre_operador`, `p`.`id_perfil` AS `id_operador`, `p`.`foto_url` AS `foto_operador`, `s`.`created_at` AS `created_at` FROM ((`servicios` `s` join `perfiles_operador` `p` on(`s`.`id_operador` = `p`.`id_perfil`)) join `usuarios` `u` on(`p`.`id_usuario` = `u`.`id_usuario`)) WHERE `p`.`validado` = 1 ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditoria_operadores`
--
ALTER TABLE `auditoria_operadores`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `id_perfil_afectado` (`id_perfil_afectado`),
  ADD KEY `id_admin_modificador` (`id_admin_modificador`);

--
-- Indices de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  ADD PRIMARY KEY (`id_mensaje`);

--
-- Indices de la tabla `perfiles_operador`
--
ALTER TABLE `perfiles_operador`
  ADD PRIMARY KEY (`id_perfil`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD PRIMARY KEY (`id_resena`),
  ADD UNIQUE KEY `id_reserva` (`id_reserva`);

--
-- Indices de la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id_reserva`),
  ADD KEY `id_turista` (`id_turista`),
  ADD KEY `id_servicio` (`id_servicio`);

--
-- Indices de la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id_servicio`),
  ADD KEY `id_operador` (`id_operador`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria_operadores`
--
ALTER TABLE `auditoria_operadores`
  MODIFY `id_auditoria` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  MODIFY `id_mensaje` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `perfiles_operador`
--
ALTER TABLE `perfiles_operador`
  MODIFY `id_perfil` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `resenas`
--
ALTER TABLE `resenas`
  MODIFY `id_resena` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id_reserva` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id_servicio` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria_operadores`
--
ALTER TABLE `auditoria_operadores`
  ADD CONSTRAINT `auditoria_operadores_ibfk_1` FOREIGN KEY (`id_perfil_afectado`) REFERENCES `perfiles_operador` (`id_perfil`),
  ADD CONSTRAINT `auditoria_operadores_ibfk_2` FOREIGN KEY (`id_admin_modificador`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `perfiles_operador`
--
ALTER TABLE `perfiles_operador`
  ADD CONSTRAINT `perfiles_operador_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD CONSTRAINT `resenas_ibfk_1` FOREIGN KEY (`id_reserva`) REFERENCES `reservas` (`id_reserva`);

--
-- Filtros para la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`id_turista`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`);

--
-- Filtros para la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD CONSTRAINT `servicios_ibfk_1` FOREIGN KEY (`id_operador`) REFERENCES `perfiles_operador` (`id_perfil`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
