-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 13-11-2025 a las 14:26:59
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

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_LimpiarContextoAuditoria` ()   BEGIN
    SET @auditoria_usuario = NULL;
    SET @auditoria_tipo_usuario = NULL;
    SET @auditoria_id_usuario = NULL;
    SET @auditoria_ip_address = NULL;
    SET @auditoria_user_agent = NULL;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_RegistrarAuditoria` (IN `_accion` VARCHAR(100), IN `_tabla_afectada` VARCHAR(100), IN `_id_registro` BIGINT UNSIGNED, IN `_valores_anteriores` JSON, IN `_valores_nuevos` JSON, IN `_descripcion` TEXT, IN `_estado` VARCHAR(50), IN `_detalles_error` TEXT)   BEGIN
    DECLARE _usuario_nombre VARCHAR(255);
    DECLARE _tipo_usuario_var VARCHAR(50);
    DECLARE _id_usuario_var BIGINT UNSIGNED;
    DECLARE _ip_address_var VARCHAR(45);
    DECLARE _user_agent_var TEXT;

    -- Obtener valores de las variables de sesión
    SET _usuario_nombre = IFNULL(@auditoria_usuario, 'Sistema');
    SET _tipo_usuario_var = IFNULL(@auditoria_tipo_usuario, 'Sistema');
    SET _id_usuario_var = @auditoria_id_usuario;
    SET _ip_address_var = IFNULL(@auditoria_ip_address, '127.0.0.1');
    SET _user_agent_var = IFNULL(@auditoria_user_agent, 'Sistema');

    -- Insertar en auditoría
    INSERT INTO `auditoria` (
        `usuario`, `tipo_usuario`, `id_usuario`, `accion`, `tabla_afectada`, 
        `id_registro`, `valores_anteriores`, `valores_nuevos`, `descripcion`,
        `ip_address`, `user_agent`, `estado`, `detalles_error`
    ) VALUES (
        _usuario_nombre, _tipo_usuario_var, _id_usuario_var, _accion, _tabla_afectada,
        _id_registro, _valores_anteriores, _valores_nuevos, _descripcion,
        _ip_address_var, _user_agent_var, _estado, _detalles_error
    );
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria`
--

CREATE TABLE `auditoria` (
  `id_auditoria` bigint(20) UNSIGNED NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuario` varchar(255) NOT NULL,
  `tipo_usuario` varchar(50) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `tabla_afectada` varchar(100) NOT NULL,
  `id_registro` bigint(20) UNSIGNED DEFAULT NULL,
  `valores_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`valores_anteriores`)),
  `valores_nuevos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`valores_nuevos`)),
  `descripcion` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `estado` varchar(50) DEFAULT 'EXITOSO',
  `detalles_error` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `auditoria`
--

INSERT INTO `auditoria` (`id_auditoria`, `fecha_registro`, `usuario`, `tipo_usuario`, `id_usuario`, `accion`, `tabla_afectada`, `id_registro`, `valores_anteriores`, `valores_nuevos`, `descripcion`, `ip_address`, `user_agent`, `estado`, `detalles_error`) VALUES
(1, '2025-11-13 05:57:36', 'Sistema', 'Sistema', NULL, 'INSERT', 'reservas', 10, NULL, '{\"id_turista\": 5, \"id_servicio\": 9, \"fecha_servicio\": \"2025-11-30\", \"estado\": \"Pendiente\", \"mensaje_turista\": \"hay refrigerio?\"}', 'Nueva reserva creada', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(2, '2025-11-13 06:16:17', 'Sistema', 'Sistema', NULL, 'UPDATE', 'reservas', 10, '{\"estado_anterior\": \"Pendiente\", \"respuesta_anterior\": null}', '{\"estado_nuevo\": \"Rechazada\", \"respuesta_nueva\": null}', 'Reserva actualizada', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(3, '2025-11-13 06:24:21', 'Sistema', 'Sistema', NULL, 'INSERT', 'reservas', 11, NULL, '{\"id_turista\": 5, \"id_servicio\": 1, \"fecha_servicio\": \"2025-11-15\", \"estado\": \"Pendiente\", \"mensaje_turista\": \"\"}', 'Nueva reserva creada', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(4, '2025-11-13 07:23:51', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 7, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Cartagena\", \"telefono_anterior\": \"3115544771\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Bahia solano\", \"telefono_nuevo\": \"3115544771\"}', 'Municipio actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(5, '2025-11-13 07:30:35', 'Sistema', 'Sistema', NULL, 'INSERT', 'servicios', 10, NULL, '{\"id_operador\": 7, \"titulo_servicio\": \"Excursion en la selva\", \"tipo_actividad\": \"Tour\", \"precio_estimado\": \"80000\"}', 'Nuevo servicio creado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(6, '2025-11-13 07:45:28', 'Sistema', 'Sistema', NULL, 'UPDATE', 'reservas', 9, '{\"estado_anterior\": \"Pendiente\", \"respuesta_anterior\": \"\"}', '{\"estado_nuevo\": \"Confirmada\", \"respuesta_nueva\": \"\"}', 'Reserva actualizada', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(7, '2025-11-13 07:48:09', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 2, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Quibdo\", \"telefono_anterior\": \"3113564537\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Quibdo\", \"telefono_nuevo\": \"3113564537\"}', 'Perfil de operador actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(8, '2025-11-13 07:49:25', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 7, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Bahia solano\", \"telefono_anterior\": \"3115544771\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Bahia solano\", \"telefono_nuevo\": \"3115544771\"}', 'Perfil de operador actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(9, '2025-11-13 08:06:30', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 2, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Quibdo\", \"telefono_anterior\": \"3113564537\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Quibdo\", \"telefono_nuevo\": \"3113564537\"}', 'Perfil de operador actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(10, '2025-11-13 08:06:49', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 2, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Quibdo\", \"telefono_anterior\": \"3113564537\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Quibdo\", \"telefono_nuevo\": \"3113564537\"}', 'Perfil de operador actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(11, '2025-11-13 08:06:57', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 2, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Quibdo\", \"telefono_anterior\": \"3113564537\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Quibdo\", \"telefono_nuevo\": \"3113564537\"}', 'Perfil de operador actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(12, '2025-11-13 08:08:36', 'Sistema', 'Sistema', NULL, 'UPDATE', 'usuarios', 3, '{\"nombre_anterior\": \"Fer\", \"email_anterior\": \"san@gmail.com\", \"rol_anterior\": \"Operador\", \"intentos_anterior\": 0, \"bloqueado_anterior\": null}', '{\"nombre_nuevo\": \"Fer\", \"email_nuevo\": \"san@gmail.com\", \"rol_nuevo\": \"Operador\", \"intentos_nuevo\": 1, \"bloqueado_nuevo\": null}', 'Campos actualizados: intentos_fallidos', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(13, '2025-11-13 12:40:37', 'Sistema', 'Sistema', NULL, 'UPDATE', 'perfiles_operador', 2, '{\"validado_anterior\": 1, \"municipio_anterior\": \"Quibdo\", \"telefono_anterior\": \"3113564537\"}', '{\"validado_nuevo\": 1, \"municipio_nuevo\": \"Quibdo\", \"telefono_nuevo\": \"3113564537\"}', 'Perfil de operador actualizado', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(14, '2025-11-13 12:41:32', 'Sistema', 'Sistema', NULL, 'UPDATE', 'usuarios', 3, '{\"nombre_anterior\": \"Fer\", \"email_anterior\": \"san@gmail.com\", \"rol_anterior\": \"Operador\", \"intentos_anterior\": 1, \"bloqueado_anterior\": null}', '{\"nombre_nuevo\": \"Fer\", \"email_nuevo\": \"san@gmail.com\", \"rol_nuevo\": \"Operador\", \"intentos_nuevo\": 2, \"bloqueado_nuevo\": null}', 'Campos actualizados: intentos_fallidos', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(15, '2025-11-13 12:42:30', 'Sistema', 'Sistema', NULL, 'UPDATE', 'usuarios', 4, '{\"nombre_anterior\": \"Alex\", \"email_anterior\": \"alex@gmail.com\", \"rol_anterior\": \"Operador\", \"intentos_anterior\": 0, \"bloqueado_anterior\": null}', '{\"nombre_nuevo\": \"Alex\", \"email_nuevo\": \"alex@gmail.com\", \"rol_nuevo\": \"Operador\", \"intentos_nuevo\": 1, \"bloqueado_nuevo\": null}', 'Campos actualizados: intentos_fallidos', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(16, '2025-11-13 12:42:36', 'Sistema', 'Sistema', NULL, 'UPDATE', 'usuarios', 4, '{\"nombre_anterior\": \"Alex\", \"email_anterior\": \"alex@gmail.com\", \"rol_anterior\": \"Operador\", \"intentos_anterior\": 1, \"bloqueado_anterior\": null}', '{\"nombre_nuevo\": \"Alex\", \"email_nuevo\": \"alex@gmail.com\", \"rol_nuevo\": \"Operador\", \"intentos_nuevo\": 0, \"bloqueado_nuevo\": null}', 'Campos actualizados: intentos_fallidos', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(17, '2025-11-13 13:12:02', 'Sistema', 'Sistema', NULL, 'UPDATE', 'mensajes', 7, '{\"leido_anterior\": 0}', '{\"leido_nuevo\": 1}', 'Mensaje marcado como leído', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(18, '2025-11-13 13:13:08', 'Camilo', 'Turista', 5, 'INSERT', 'mensajes', 8, NULL, '{\"id_usuario\": 5, \"id_operador\": 7, \"mensaje\": \"aun está disponible?\", \"leido\": 0}', 'Nuevo mensaje enviado', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', 'EXITOSO', NULL),
(19, '2025-11-13 13:14:03', 'Sistema', 'Sistema', NULL, 'UPDATE', 'usuarios', 3, '{\"nombre_anterior\": \"Fer\", \"email_anterior\": \"san@gmail.com\", \"rol_anterior\": \"Operador\", \"intentos_anterior\": 2, \"bloqueado_anterior\": null}', '{\"nombre_nuevo\": \"Fer\", \"email_nuevo\": \"san@gmail.com\", \"rol_nuevo\": \"Operador\", \"intentos_nuevo\": 3, \"bloqueado_nuevo\": \"2025-11-13 08:16:03\"}', 'Campos actualizados: intentos_fallidos', '127.0.0.1', 'Sistema', 'EXITOSO', NULL),
(20, '2025-11-13 13:15:09', 'Sistema', 'Sistema', NULL, 'UPDATE', 'usuarios', 3, '{\"nombre_anterior\": \"Fer\", \"email_anterior\": \"san@gmail.com\", \"rol_anterior\": \"Operador\", \"intentos_anterior\": 3, \"bloqueado_anterior\": \"2025-11-13 08:16:03\"}', '{\"nombre_nuevo\": \"Fer\", \"email_nuevo\": \"san@gmail.com\", \"rol_nuevo\": \"Operador\", \"intentos_nuevo\": 4, \"bloqueado_nuevo\": \"2025-11-13 08:17:09\"}', 'Campos actualizados: intentos_fallidos, cuenta_bloqueada', '127.0.0.1', 'Sistema', 'EXITOSO', NULL);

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
(5, 7, 'hola', 1, '2025-11-10 01:50:50', 7),
(5, 7, 'aun está disponible?', 0, '2025-11-13 08:13:08', 8);

--
-- Disparadores `mensajes`
--
DELIMITER $$
CREATE TRIGGER `trg_Mensajes_After_Insert` AFTER INSERT ON `mensajes` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'INSERT',
        'mensajes',
        NEW.id_mensaje,
        NULL,
        JSON_OBJECT(
            'id_usuario', NEW.id_usuario,
            'id_operador', NEW.id_operador,
            'mensaje', SUBSTRING(NEW.mensaje, 1, 100),  -- Solo primeros 100 chars
            'leido', NEW.leido
        ),
        'Nuevo mensaje enviado',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Mensajes_After_Update` AFTER UPDATE ON `mensajes` FOR EACH ROW BEGIN
    -- Solo auditar cuando se marca como leído
    IF OLD.leido = 0 AND NEW.leido = 1 THEN
        CALL sp_RegistrarAuditoria(
            'UPDATE',
            'mensajes',
            NEW.id_mensaje,
            JSON_OBJECT('leido_anterior', OLD.leido),
            JSON_OBJECT('leido_nuevo', NEW.leido),
            'Mensaje marcado como leído',
            'EXITOSO',
            NULL
        );
        
        CALL sp_LimpiarContextoAuditoria();
    END IF;
END
$$
DELIMITER ;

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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `eliminado` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `perfiles_operador`
--

INSERT INTO `perfiles_operador` (`id_perfil`, `id_usuario`, `municipio`, `descripcion_bio`, `telefono_contacto`, `foto_url`, `validado`, `created_at`, `eliminado`) VALUES
(2, 3, 'Quibdo', NULL, '3113564537', 'https://tse3.mm.bing.net/th/id/OIP.4tcnHxWcqSg7ScmvWojDaQHaHa?cb=ucfimgc2&rs=1&pid=ImgDetMain&o=7&rm=3', 1, '2025-11-05 01:40:00', 0),
(7, 4, 'Bahia solano', 'oh mae gosh', '3115544771', 'https://th.bing.com/th/id/R.a8f8ccd598016171eda063d322a8dfc1?rik=YgTQf1R34DWpTA&pid=ImgRaw&r=0', 1, '2025-11-10 03:14:30', 0);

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
DELIMITER $$
CREATE TRIGGER `trg_PerfilesOperador_After_Update` AFTER UPDATE ON `perfiles_operador` FOR EACH ROW BEGIN
    DECLARE _descripcion TEXT;
    
    -- Determinar qué cambió
    IF OLD.validado <> NEW.validado THEN
        SET _descripcion = CONCAT('Validación cambiada de ', OLD.validado, ' a ', NEW.validado);
    ELSEIF OLD.municipio <> NEW.municipio THEN
        SET _descripcion = 'Municipio actualizado';
    ELSE
        SET _descripcion = 'Perfil de operador actualizado';
    END IF;
    
    CALL sp_RegistrarAuditoria(
        'UPDATE',
        'perfiles_operador',
        NEW.id_perfil,
        JSON_OBJECT(
            'validado_anterior', OLD.validado,
            'municipio_anterior', OLD.municipio,
            'telefono_anterior', OLD.telefono_contacto
        ),
        JSON_OBJECT(
            'validado_nuevo', NEW.validado,
            'municipio_nuevo', NEW.municipio,
            'telefono_nuevo', NEW.telefono_contacto
        ),
        _descripcion,
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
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
(1, 3, 5, 'muy buen servicio', '2025-11-05 22:29:24'),
(3, 6, 2, 'no está mal...', '2025-11-12 21:26:00');

--
-- Disparadores `resenas`
--
DELIMITER $$
CREATE TRIGGER `trg_Resenas_After_Insert` AFTER INSERT ON `resenas` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'INSERT',
        'resenas',
        NEW.id_resena,
        NULL,
        JSON_OBJECT(
            'id_reserva', NEW.id_reserva,
            'calificacion', NEW.calificacion,
            'comentario', SUBSTRING(NEW.comentario, 1, 100)  -- Solo primeros 100 chars
        ),
        'Nueva reseña creada',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Resenas_After_Update` AFTER UPDATE ON `resenas` FOR EACH ROW BEGIN
    -- Solo auditar si hay cambios reales
    IF OLD.calificacion <> NEW.calificacion OR OLD.comentario <> NEW.comentario THEN
        CALL sp_RegistrarAuditoria(
            'UPDATE',
            'resenas',
            NEW.id_resena,
            JSON_OBJECT(
                'calificacion_anterior', OLD.calificacion,
                'comentario_anterior', SUBSTRING(OLD.comentario, 1, 100)
            ),
            JSON_OBJECT(
                'calificacion_nuevo', NEW.calificacion,
                'comentario_nuevo', SUBSTRING(NEW.comentario, 1, 100)
            ),
            'Reseña actualizada',
            'EXITOSO',
            NULL
        );
        
        CALL sp_LimpiarContextoAuditoria();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Resenas_Before_Delete` BEFORE DELETE ON `resenas` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'DELETE',
        'resenas',
        OLD.id_resena,
        JSON_OBJECT(
            'id_reserva', OLD.id_reserva,
            'calificacion', OLD.calificacion,
            'comentario', SUBSTRING(OLD.comentario, 1, 100)
        ),
        NULL,
        'Reseña eliminada',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;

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
(9, 5, 9, '2025-11-26', 'Confirmada', '2025-11-10 05:28:01', 'hola', ''),
(10, 5, 9, '2025-11-30', 'Rechazada', '2025-11-13 05:57:36', 'hay refrigerio?', NULL),
(11, 5, 1, '2025-11-15', 'Pendiente', '2025-11-13 06:24:21', '', NULL);

--
-- Disparadores `reservas`
--
DELIMITER $$
CREATE TRIGGER `trg_Reservas_After_Insert` AFTER INSERT ON `reservas` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'INSERT',
        'reservas',
        NEW.id_reserva,
        NULL,  -- No hay valores anteriores en INSERT
        JSON_OBJECT(
            'id_turista', NEW.id_turista,
            'id_servicio', NEW.id_servicio,
            'fecha_servicio', NEW.fecha_servicio,
            'estado', NEW.estado,
            'mensaje_turista', NEW.mensaje_turista
        ),
        'Nueva reserva creada',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Reservas_After_Update` AFTER UPDATE ON `reservas` FOR EACH ROW BEGIN
    -- Solo auditar si hay cambios reales
    IF OLD.estado <> NEW.estado OR OLD.respuesta <> NEW.respuesta THEN
        CALL sp_RegistrarAuditoria(
            'UPDATE',
            'reservas',
            NEW.id_reserva,
            JSON_OBJECT(
                'estado_anterior', OLD.estado,
                'respuesta_anterior', OLD.respuesta
            ),
            JSON_OBJECT(
                'estado_nuevo', NEW.estado,
                'respuesta_nueva', NEW.respuesta
            ),
            'Reserva actualizada',
            'EXITOSO',
            NULL
        );
        
        CALL sp_LimpiarContextoAuditoria();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `respuestas`
--

CREATE TABLE `respuestas` (
  `id_respuesta` bigint(20) NOT NULL,
  `id_mensaje` bigint(20) NOT NULL,
  `id_usuario` bigint(20) NOT NULL,
  `id_operador` bigint(20) NOT NULL,
  `mensaje` int(11) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `respuestas`
--

INSERT INTO `respuestas` (`id_respuesta`, `id_mensaje`, `id_usuario`, `id_operador`, `mensaje`, `fecha`) VALUES
(1, 7, 5, 7, 0, '2025-11-13 08:12:02');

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
  `foto_portada_url` varchar(1024) DEFAULT NULL,
  `precio_estimado` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `eliminado` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `servicios`
--

INSERT INTO `servicios` (`id_servicio`, `id_operador`, `titulo_servicio`, `descripcion_detallada`, `tipo_actividad`, `foto_portada_url`, `precio_estimado`, `created_at`, `eliminado`) VALUES
(1, 2, 'Apartamento en las terrazas', 'alojamiento para viajeros', 'Alojamiento', 'https://th.bing.com/th/id/OIP.jxD4E4pgtzXiKxKu8Spl3AHaFH?w=248&h=180&c=7&r=0&o=7&cb=ucfimgc2&pid=1.7&rm=3', '150000', '2025-11-05 21:33:30', 0),
(9, 7, 'Avistamiento de ballenas', '12345678', 'Tour', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcToedcCjZ79UQijYNiWTF9ts__c838d3Dtp_Q&s ', '40000', '2025-11-10 03:15:07', 0),
(10, 7, 'Excursion en la selva', 'Más allá del último camino pavimentado, donde el mapa se convierte en un borrón de verde, comienza el verdadero reino. Aquí, el aire espeso carga el susurro de hojas ancestrales y el aliento húmedo de la tierra. Cada paso es una intrusión, un eco perdido en una sinfonía de vida que no conoce la prisa del hombre. Este no es un lugar para los que buscan respuestas simples, sino para los que se atreven a perderse en las preguntas que susurra la jungla.', 'Tour', 'https://www.triviantes.com/wp-content/uploads/2023/06/Departamento-Choco-de-Colombia-4.jpg', '80000', '2025-11-13 07:30:35', 0);

--
-- Disparadores `servicios`
--
DELIMITER $$
CREATE TRIGGER `trg_Servicios_After_Insert` AFTER INSERT ON `servicios` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'INSERT',
        'servicios',
        NEW.id_servicio,
        NULL,
        JSON_OBJECT(
            'id_operador', NEW.id_operador,
            'titulo_servicio', NEW.titulo_servicio,
            'tipo_actividad', NEW.tipo_actividad,
            'precio_estimado', NEW.precio_estimado
        ),
        'Nuevo servicio creado',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Servicios_After_Update` AFTER UPDATE ON `servicios` FOR EACH ROW BEGIN
    DECLARE _descripcion TEXT;
    DECLARE _campos_cambiados TEXT DEFAULT '';
    
    -- Verificar qué campos cambiaron
    IF OLD.titulo_servicio <> NEW.titulo_servicio THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'titulo, ');
    END IF;
    
    IF OLD.tipo_actividad <> NEW.tipo_actividad THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'tipo_actividad, ');
    END IF;
    
    IF OLD.precio_estimado <> NEW.precio_estimado THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'precio_estimado, ');
    END IF;
    
    IF OLD.descripcion_detallada <> NEW.descripcion_detallada THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'descripcion, ');
    END IF;
    
    -- Si hay cambios, registrar auditoría
    IF LENGTH(_campos_cambiados) > 0 THEN
        SET _campos_cambiados = SUBSTRING(_campos_cambiados, 1, LENGTH(_campos_cambiados) - 2);
        SET _descripcion = CONCAT('Servicio actualizado: ', _campos_cambiados);
        
        CALL sp_RegistrarAuditoria(
            'UPDATE',
            'servicios',
            NEW.id_servicio,
            JSON_OBJECT(
                'titulo_anterior', OLD.titulo_servicio,
                'tipo_actividad_anterior', OLD.tipo_actividad,
                'precio_anterior', OLD.precio_estimado,
                'descripcion_anterior', OLD.descripcion_detallada
            ),
            JSON_OBJECT(
                'titulo_nuevo', NEW.titulo_servicio,
                'tipo_actividad_nuevo', NEW.tipo_actividad,
                'precio_nuevo', NEW.precio_estimado,
                'descripcion_nuevo', NEW.descripcion_detallada
            ),
            _descripcion,
            'EXITOSO',
            NULL
        );
        
        CALL sp_LimpiarContextoAuditoria();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Servicios_Before_Delete` BEFORE DELETE ON `servicios` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'DELETE',
        'servicios',
        OLD.id_servicio,
        JSON_OBJECT(
            'titulo_servicio', OLD.titulo_servicio,
            'tipo_actividad', OLD.tipo_actividad,
            'id_operador', OLD.id_operador
        ),
        NULL,
        'Servicio eliminado',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;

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
  `cuenta_bloqueada_hasta` timestamp NULL DEFAULT NULL,
  `eliminado` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_completo`, `email`, `hash_password`, `rol`, `created_at`, `intentos_fallidos`, `cuenta_bloqueada_hasta`, `eliminado`) VALUES
(3, 'Fer', 'san@gmail.com', '$2y$10$t6T9hnSLulM7WdS/D40MA.cgY7YPRLboB/B2vaLJhky4559V0WSx.', 'Operador', '2025-11-05 01:40:00', 4, '2025-11-13 13:17:09', 0),
(4, 'Alex', 'alex@gmail.com', '$2y$10$2Hk/fbRd39eyOA6SUQobDOFeggZ7utYGHIzURVoVBZZ4YJvnjGStm', 'Operador', '2025-11-05 20:55:42', 0, NULL, 0),
(5, 'Camilo', 'camilo@gmail.com', '12345678', 'Turista', '2025-11-05 22:24:46', 0, NULL, 0),
(6, 'Anderson', 'anderson@gmail.com', '12345678', 'Admin', '2025-11-06 00:08:46', 0, NULL, 0),
(13, 'andres zuñiga', 'andres@gmail.com', '$2y$10$A8rIRE1c.yGKaKHFTOtfau8U9cLu7ChsC/aLjXrcR/UAaTmBVh2uy', 'Turista', '2025-11-13 01:46:35', 0, NULL, 0),
(16, 'julian casas', 'julian@gmail.com', '$2y$10$RBuyRWeZ5oZTjKGQwe/XuOzcluP.GUWB.iQLuuseLc0phJG8BzcX.', 'Turista', '2025-11-13 01:56:06', 0, NULL, 0),
(17, 'Tom borlands', 'tom@gmail.com', '$2y$10$Vc1n0rjLT3pSQvfHExd9SOybLl0/NuI6EQrBlHM/341ORYVYz4m9O', 'Turista', '2025-11-13 01:57:40', 0, NULL, 0),
(19, 'julia salcedo', 'julia@gmail.com', '$2y$10$iWPpuJzbmSJdRdAfAeUZRu4SemRIgfRE5AO88xNc2EWdXZ3e3Mx.6', 'Turista', '2025-11-13 01:58:48', 0, NULL, 0),
(23, 'andrade', 'andrade@gmail.com', '$2y$10$/A08p4vI6LaErBQRdcf2zuhIDtFvCaNNgoL7b05DFr/QLEYJ9z8Ha', 'Turista', '2025-11-13 02:02:55', 0, NULL, 0);

--
-- Disparadores `usuarios`
--
DELIMITER $$
CREATE TRIGGER `trg_Usuarios_After_Insert` AFTER INSERT ON `usuarios` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'INSERT',
        'usuarios',
        NEW.id_usuario,
        NULL,
        JSON_OBJECT(
            'nombre_completo', NEW.nombre_completo,
            'email', NEW.email,
            'rol', NEW.rol
        ),
        'Nuevo usuario registrado',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Usuarios_After_Update` AFTER UPDATE ON `usuarios` FOR EACH ROW BEGIN
    DECLARE _descripcion TEXT;
    DECLARE _campos_cambiados TEXT DEFAULT '';
    
    -- Verificar qué campos cambiaron
    IF OLD.nombre_completo <> NEW.nombre_completo THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'nombre, ');
    END IF;
    
    IF OLD.email <> NEW.email THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'email, ');
    END IF;
    
    IF OLD.rol <> NEW.rol THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'rol, ');
    END IF;
    
    IF OLD.intentos_fallidos <> NEW.intentos_fallidos THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'intentos_fallidos, ');
    END IF;
    
    IF OLD.cuenta_bloqueada_hasta <> NEW.cuenta_bloqueada_hasta THEN
        SET _campos_cambiados = CONCAT(_campos_cambiados, 'cuenta_bloqueada, ');
    END IF;
    
    -- Si hay cambios, registrar auditoría
    IF LENGTH(_campos_cambiados) > 0 THEN
        SET _campos_cambiados = SUBSTRING(_campos_cambiados, 1, LENGTH(_campos_cambiados) - 2);
        SET _descripcion = CONCAT('Campos actualizados: ', _campos_cambiados);
        
        CALL sp_RegistrarAuditoria(
            'UPDATE',
            'usuarios',
            NEW.id_usuario,
            JSON_OBJECT(
                'nombre_anterior', OLD.nombre_completo,
                'email_anterior', OLD.email,
                'rol_anterior', OLD.rol,
                'intentos_anterior', OLD.intentos_fallidos,
                'bloqueado_anterior', OLD.cuenta_bloqueada_hasta
            ),
            JSON_OBJECT(
                'nombre_nuevo', NEW.nombre_completo,
                'email_nuevo', NEW.email,
                'rol_nuevo', NEW.rol,
                'intentos_nuevo', NEW.intentos_fallidos,
                'bloqueado_nuevo', NEW.cuenta_bloqueada_hasta
            ),
            _descripcion,
            'EXITOSO',
            NULL
        );
        
        CALL sp_LimpiarContextoAuditoria();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_Usuarios_Before_Delete` BEFORE DELETE ON `usuarios` FOR EACH ROW BEGIN
    CALL sp_RegistrarAuditoria(
        'DELETE',
        'usuarios',
        OLD.id_usuario,
        JSON_OBJECT(
            'nombre_completo', OLD.nombre_completo,
            'email', OLD.email,
            'rol', OLD.rol,
            'fecha_creacion', OLD.created_at
        ),
        NULL,
        'Usuario eliminado del sistema',
        'EXITOSO',
        NULL
    );
    
    CALL sp_LimpiarContextoAuditoria();
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_actividad_usuarios`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_actividad_usuarios` (
`usuario` varchar(255)
,`tipo_usuario` varchar(50)
,`total_acciones` bigint(21)
,`errores` decimal(22,0)
,`ultima_actividad` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_auditoria_errores`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_auditoria_errores` (
`fecha_registro` timestamp
,`usuario` varchar(255)
,`accion` varchar(100)
,`tabla_afectada` varchar(100)
,`descripcion` text
,`detalles_error` text
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_auditoria_reciente`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_auditoria_reciente` (
`fecha_registro` timestamp
,`usuario` varchar(255)
,`tipo_usuario` varchar(50)
,`accion` varchar(100)
,`tabla_afectada` varchar(100)
,`descripcion` text
,`estado` varchar(50)
);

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
,`eliminado` tinyint(1)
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
,`foto_portada_url` varchar(1024)
,`precio_estimado` varchar(100)
,`municipio` varchar(100)
,`nombre_operador` varchar(255)
,`id_operador` bigint(20) unsigned
,`foto_operador` varchar(255)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_actividad_usuarios`
--
DROP TABLE IF EXISTS `vw_actividad_usuarios`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_actividad_usuarios`  AS SELECT `auditoria`.`usuario` AS `usuario`, `auditoria`.`tipo_usuario` AS `tipo_usuario`, count(0) AS `total_acciones`, sum(case when `auditoria`.`estado` = 'ERROR' then 1 else 0 end) AS `errores`, max(`auditoria`.`fecha_registro`) AS `ultima_actividad` FROM `auditoria` GROUP BY `auditoria`.`usuario`, `auditoria`.`tipo_usuario` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_auditoria_errores`
--
DROP TABLE IF EXISTS `vw_auditoria_errores`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_auditoria_errores`  AS SELECT `auditoria`.`fecha_registro` AS `fecha_registro`, `auditoria`.`usuario` AS `usuario`, `auditoria`.`accion` AS `accion`, `auditoria`.`tabla_afectada` AS `tabla_afectada`, `auditoria`.`descripcion` AS `descripcion`, `auditoria`.`detalles_error` AS `detalles_error` FROM `auditoria` WHERE `auditoria`.`estado` = 'ERROR' ORDER BY `auditoria`.`fecha_registro` DESC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_auditoria_reciente`
--
DROP TABLE IF EXISTS `vw_auditoria_reciente`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_auditoria_reciente`  AS SELECT `auditoria`.`fecha_registro` AS `fecha_registro`, `auditoria`.`usuario` AS `usuario`, `auditoria`.`tipo_usuario` AS `tipo_usuario`, `auditoria`.`accion` AS `accion`, `auditoria`.`tabla_afectada` AS `tabla_afectada`, `auditoria`.`descripcion` AS `descripcion`, `auditoria`.`estado` AS `estado` FROM `auditoria` ORDER BY `auditoria`.`fecha_registro` DESC LIMIT 0, 1000 ;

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

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_resumen_operador`  AS SELECT `p`.`id_perfil` AS `id_perfil`, `p`.`descripcion_bio` AS `descripcion_bio`, `p`.`eliminado` AS `eliminado`, `p`.`telefono_contacto` AS `telefono_contacto`, `p`.`foto_url` AS `foto_url`, `p`.`id_usuario` AS `id_usuario`, `u`.`nombre_completo` AS `nombre_completo`, `u`.`email` AS `email`, `p`.`municipio` AS `municipio`, `p`.`validado` AS `validado`, `p`.`created_at` AS `created_at`, (select count(0) from `servicios` `s` where `s`.`id_operador` = `p`.`id_perfil`) AS `total_servicios`, (select count(0) from ((`resenas` `re` join `reservas` `r` on(`re`.`id_reserva` = `r`.`id_reserva`)) join `servicios` `s` on(`r`.`id_servicio` = `s`.`id_servicio`)) where `s`.`id_operador` = `p`.`id_perfil`) AS `total_resenas`, (select avg(`re`.`calificacion`) from ((`resenas` `re` join `reservas` `r` on(`re`.`id_reserva` = `r`.`id_reserva`)) join `servicios` `s` on(`r`.`id_servicio` = `s`.`id_servicio`)) where `s`.`id_operador` = `p`.`id_perfil`) AS `calificacion_promedio` FROM (`perfiles_operador` `p` join `usuarios` `u` on(`p`.`id_usuario` = `u`.`id_usuario`)) ;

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
-- Indices de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `idx_fecha` (`fecha_registro`),
  ADD KEY `idx_usuario` (`usuario`),
  ADD KEY `idx_accion` (`accion`),
  ADD KEY `idx_tabla` (`tabla_afectada`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `fk_auditoria_usuario` (`id_usuario`);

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
-- Indices de la tabla `respuestas`
--
ALTER TABLE `respuestas`
  ADD PRIMARY KEY (`id_respuesta`);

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
-- AUTO_INCREMENT de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  MODIFY `id_auditoria` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  MODIFY `id_mensaje` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `perfiles_operador`
--
ALTER TABLE `perfiles_operador`
  MODIFY `id_perfil` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `resenas`
--
ALTER TABLE `resenas`
  MODIFY `id_resena` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id_reserva` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `respuestas`
--
ALTER TABLE `respuestas`
  MODIFY `id_respuesta` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id_servicio` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL;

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
