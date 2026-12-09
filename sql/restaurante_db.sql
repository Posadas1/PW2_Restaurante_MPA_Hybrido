-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 09-12-2026 a las 09:43:22
-- Versión del servidor: 10.11.19-MariaDB
-- Versión de PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `restaurante_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_logs`
--

CREATE TABLE `auditoria_logs` (
  `ID_LOG` bigint(20) UNSIGNED NOT NULL,
  `ID_USUARIO` int(10) UNSIGNED DEFAULT NULL,
  `ACCION` varchar(80) NOT NULL,
  `TABLA_AFECTADA` varchar(60) NOT NULL,
  `ID_REGISTRO` varchar(60) DEFAULT NULL,
  `DETALLE_JSON` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`DETALLE_JSON`)),
  `IP_ORIGEN` varchar(45) DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cajas`
--

CREATE TABLE `cajas` (
  `ID_CAJA` int(10) UNSIGNED NOT NULL,
  `ID_USUARIO_APERTURA` int(10) UNSIGNED NOT NULL,
  `ID_USUARIO_CIERRE` int(10) UNSIGNED DEFAULT NULL,
  `MONTO_INICIAL` decimal(10,2) NOT NULL DEFAULT 0.00,
  `MONTO_CIERRE` decimal(10,2) DEFAULT NULL,
  `FECHA_APERTURA` datetime NOT NULL DEFAULT current_timestamp(),
  `FECHA_CIERRE` datetime DEFAULT NULL,
  `ESTADO` enum('abierta','cerrada') NOT NULL DEFAULT 'abierta',
  `OBSERVACIONES` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cajas`
--

INSERT INTO `cajas` (`ID_CAJA`, `ID_USUARIO_APERTURA`, `ID_USUARIO_CIERRE`, `MONTO_INICIAL`, `MONTO_CIERRE`, `FECHA_APERTURA`, `FECHA_CIERRE`, `ESTADO`, `OBSERVACIONES`) VALUES
(1, 3, 3, 1000.00, 1937.95, '2026-12-09 01:19:31', '2026-12-09 01:50:23', 'cerrada', ' | Cierre: Hoy no vendimos nada'),
(2, 3, NULL, 1250.00, NULL, '2026-12-09 01:50:32', NULL, 'abierta', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `ID_CATEGORIA` int(10) UNSIGNED NOT NULL,
  `NOMBRE` varchar(80) NOT NULL,
  `DESCRIPCION` varchar(200) DEFAULT NULL,
  `ACTIVA` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`ID_CATEGORIA`, `NOMBRE`, `DESCRIPCION`, `ACTIVA`) VALUES
(1, 'Entradas', 'Entradas y aperitivos', 1),
(2, 'Platos Fuertes', 'Especialidades principales', 1),
(3, 'Bebidas', 'Refrescos, jugos y bebidas calientes', 1),
(4, 'Postres', 'Postres y dulces', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_pedidos`
--

CREATE TABLE `detalle_pedidos` (
  `ID_DETALLE` int(10) UNSIGNED NOT NULL,
  `ID_PEDIDO` int(10) UNSIGNED NOT NULL,
  `ID_PLATILLO` int(10) UNSIGNED NOT NULL,
  `CANTIDAD` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `PRECIO_UNITARIO` decimal(10,2) NOT NULL,
  `OBSERVACIONES` varchar(200) DEFAULT NULL,
  `ESTADO_COCINA` enum('pendiente','en_preparacion','listo','entregado','cancelado') NOT NULL DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_pedidos`
--

INSERT INTO `detalle_pedidos` (`ID_DETALLE`, `ID_PEDIDO`, `ID_PLATILLO`, `CANTIDAD`, `PRECIO_UNITARIO`, `OBSERVACIONES`, `ESTADO_COCINA`) VALUES
(19, 19, 1, 1, 35.00, NULL, 'listo'),
(20, 19, 1, 1, 35.00, NULL, 'listo'),
(21, 20, 1, 1, 35.00, NULL, 'listo'),
(22, 21, 1, 1, 35.00, NULL, 'listo'),
(23, 22, 2, 1, 800.00, NULL, 'listo'),
(24, 23, 1, 1, 35.00, NULL, 'listo'),
(25, 24, 1, 1, 35.00, NULL, 'listo'),
(26, 25, 1, 1, 35.00, NULL, 'listo'),
(27, 26, 1, 1, 35.00, NULL, 'listo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_pedido_modificadores`
--

CREATE TABLE `detalle_pedido_modificadores` (
  `ID_DETALLE_MODIFICADOR` int(10) UNSIGNED NOT NULL,
  `ID_DETALLE` int(10) UNSIGNED NOT NULL,
  `ID_MODIFICADOR` int(10) UNSIGNED NOT NULL,
  `PRECIO_APLICADO` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facturas`
--

CREATE TABLE `facturas` (
  `ID_FACTURA` int(10) UNSIGNED NOT NULL,
  `ID_PEDIDO` int(10) UNSIGNED NOT NULL,
  `ID_CAJA` int(10) UNSIGNED NOT NULL,
  `ID_CAJERO` int(10) UNSIGNED NOT NULL,
  `NUMERO_FACTURA` varchar(30) NOT NULL,
  `SUBTOTAL` decimal(10,2) NOT NULL,
  `IMPUESTO` decimal(10,2) NOT NULL DEFAULT 0.00,
  `DESCUENTO` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TOTAL` decimal(10,2) NOT NULL,
  `ESTADO` enum('emitida','pagada','anulada') NOT NULL DEFAULT 'emitida',
  `EMITIDA_EN` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `facturas`
--

INSERT INTO `facturas` (`ID_FACTURA`, `ID_PEDIDO`, `ID_CAJA`, `ID_CAJERO`, `NUMERO_FACTURA`, `SUBTOTAL`, `IMPUESTO`, `DESCUENTO`, `TOTAL`, `ESTADO`, `EMITIDA_EN`) VALUES
(1, 19, 1, 3, 'FAC-20261209-00019', 70.00, 0.00, 0.00, 70.00, 'pagada', '2026-12-09 01:21:01'),
(2, 20, 1, 3, 'FAC-20261209-00020', 35.00, 3.75, 10.00, 28.75, 'pagada', '2026-12-09 01:23:19'),
(3, 21, 1, 3, 'FAC-20261209-00021', 35.00, 4.20, 0.00, 39.20, 'pagada', '2026-12-09 01:27:09'),
(4, 22, 1, 3, 'FAC-20261209-00022', 800.00, 0.00, 0.00, 800.00, 'pagada', '2026-12-09 01:40:36'),
(5, 23, 2, 3, 'FAC-20261209-00023', 35.00, 0.00, 0.00, 35.00, 'pagada', '2026-12-09 02:25:16'),
(6, 24, 2, 3, 'FAC-20261209-00024', 35.00, 0.00, 0.00, 35.00, 'pagada', '2026-12-09 02:25:21'),
(7, 25, 2, 3, 'FAC-20261209-00025', 35.00, 0.00, 0.00, 35.00, 'pagada', '2026-12-09 02:25:25');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mesas`
--

CREATE TABLE `mesas` (
  `ID_MESA` int(10) UNSIGNED NOT NULL,
  `NUMERO_MESA` varchar(20) NOT NULL,
  `CAPACIDAD` tinyint(3) UNSIGNED NOT NULL DEFAULT 4,
  `ESTADO` enum('disponible','ocupada','reservada') NOT NULL DEFAULT 'disponible',
  `ORIENTACION` enum('horizontal','vertical') NOT NULL DEFAULT 'horizontal',
  `POS_X` int(11) NOT NULL DEFAULT 24,
  `POS_Y` int(11) NOT NULL DEFAULT 24
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mesas`
--

INSERT INTO `mesas` (`ID_MESA`, `NUMERO_MESA`, `CAPACIDAD`, `ESTADO`, `ORIENTACION`, `POS_X`, `POS_Y`) VALUES
(1, 'A1', 5, 'disponible', 'horizontal', 20, 40),
(2, 'A2', 2, 'ocupada', 'horizontal', 300, 40),
(4, 'A3', 8, 'disponible', 'horizontal', 20, 260),
(5, 'MESA VIP', 4, 'disponible', 'horizontal', 280, 260);

--
-- Disparadores `mesas`
--
DELIMITER $$
CREATE TRIGGER `TRG_MESAS_EVITAR_LIBERAR_CON_PENDIENTES` BEFORE UPDATE ON `mesas` FOR EACH ROW begin
    declare PEDIDOS_PENDIENTES int default 0;

    if OLD.ESTADO <> 'disponible' and NEW.ESTADO = 'disponible' then
        select count(*)
        into PEDIDOS_PENDIENTES
        from PEDIDOS P
        where P.ID_MESA = NEW.ID_MESA
          and P.ESTADO in ('abierto', 'en_cocina', 'servido');

        if PEDIDOS_PENDIENTES > 0 then
            signal sqlstate '45000'
                set message_text = 'No se puede liberar la mesa: tiene pedidos pendientes de liquidación.';
        end if;
    end if;
end
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modificadores`
--

CREATE TABLE `modificadores` (
  `ID_MODIFICADOR` int(10) UNSIGNED NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `PRECIO_EXTRA` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ACTIVO` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `ID_PAGO` int(10) UNSIGNED NOT NULL,
  `ID_FACTURA` int(10) UNSIGNED NOT NULL,
  `METODO_PAGO` enum('efectivo','tarjeta','transferencia','otro') NOT NULL,
  `MONTO` decimal(10,2) NOT NULL,
  `REFERENCIA` varchar(80) DEFAULT NULL,
  `PAGADO_EN` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`ID_PAGO`, `ID_FACTURA`, `METODO_PAGO`, `MONTO`, `REFERENCIA`, `PAGADO_EN`) VALUES
(1, 1, 'efectivo', 70.00, NULL, '2026-12-09 01:21:01'),
(2, 2, 'efectivo', 28.75, NULL, '2026-12-09 01:23:19'),
(3, 3, 'efectivo', 39.20, NULL, '2026-12-09 01:27:09'),
(4, 4, 'efectivo', 800.00, NULL, '2026-12-09 01:40:36'),
(5, 5, 'efectivo', 35.00, NULL, '2026-12-09 02:25:16'),
(6, 6, 'efectivo', 35.00, NULL, '2026-12-09 02:25:21'),
(7, 7, 'efectivo', 35.00, NULL, '2026-12-09 02:25:25');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `ID_PEDIDO` int(10) UNSIGNED NOT NULL,
  `ID_MESA` int(10) UNSIGNED NOT NULL,
  `ID_MESERO` int(10) UNSIGNED NOT NULL,
  `ESTADO` enum('abierto','en_cocina','listo','servido','facturado') NOT NULL DEFAULT 'abierto',
  `NOTAS_GENERALES` varchar(255) DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp(),
  `ACTUALIZADO_EN` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`ID_PEDIDO`, `ID_MESA`, `ID_MESERO`, `ESTADO`, `NOTAS_GENERALES`, `CREADO_EN`, `ACTUALIZADO_EN`) VALUES
(19, 1, 1, 'facturado', 'Cliente: Marco | Personas: 2 | Servicio: dine_in', '2026-12-08 02:16:29', '2026-12-09 01:21:01'),
(20, 1, 1, 'facturado', 'Cliente: Pedro | Personas: 2 | Servicio: dine_in', '2026-12-08 02:27:08', '2026-12-09 01:23:19'),
(21, 1, 1, 'facturado', 'Cliente: Marco | Personas: 2 | Servicio: dine_in', '2026-12-09 01:25:40', '2026-12-09 01:27:09'),
(22, 5, 1, 'facturado', 'Cliente: Marco | Personas: 4 | Servicio: dine_in', '2026-12-09 01:38:38', '2026-12-09 01:40:36'),
(23, 1, 1, 'facturado', 'Cliente: Cliente de mostrador | Personas: 2 | Servicio: dine_in', '2026-12-09 01:49:04', '2026-12-09 02:25:16'),
(24, 1, 1, 'facturado', 'Cliente: Maya | Personas: 2 | Servicio: dine_in', '2026-12-09 01:49:32', '2026-12-09 02:25:21'),
(25, 4, 3, 'facturado', 'Cliente: Cliente de mostrador | Personas: 2 | Servicio: dine_in', '2026-12-09 02:16:06', '2026-12-09 02:25:25'),
(26, 2, 3, 'listo', 'Cliente: Cliente de mostrador | Personas: 2 | Servicio: dine_in', '2026-12-09 02:35:59', '2026-12-09 02:36:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `platillos`
--

CREATE TABLE `platillos` (
  `ID_PLATILLO` int(10) UNSIGNED NOT NULL,
  `ID_CATEGORIA` int(10) UNSIGNED NOT NULL,
  `NOMBRE` varchar(120) NOT NULL,
  `DESCRIPCION` text DEFAULT NULL,
  `PRECIO` decimal(10,2) NOT NULL,
  `IMAGEN_URL` varchar(255) DEFAULT NULL,
  `DISPONIBLE` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `platillos`
--

INSERT INTO `platillos` (`ID_PLATILLO`, `ID_CATEGORIA`, `NOMBRE`, `DESCRIPCION`, `PRECIO`, `IMAGEN_URL`, `DISPONIBLE`) VALUES
(1, 3, 'Limonada', 'Refresco Natural', 35.00, 'https://imgs.search.brave.com/F8Y-i6WtfKy8jEWVls6NTo5a_Pqpnjd5ECiCoanI_Nk/rs:fit:860:0:0:0/g:ce/aHR0cHM6Ly90aGVv/dGhlcnNpZGVvZnRo/ZXRvcnRpbGxhLmNv/bS93cC1jb250ZW50/L3VwbG9hZHMvMjAx/MS8wNi9saW1vbmFk/YS5qcGc', 1),
(2, 2, 'corte de cordero', 'termino medio', 800.00, 'https://media.istockphoto.com/id/467413730/es/foto/org%C3%A1nico-chuletas-de-cordero-a-la-parrilla.jpg?s=612x612&w=0&k=20&c=zds99fj1wCG93QU0csVFE3pxSOmKIRCZehfgFGeIUfI=', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservaciones`
--

CREATE TABLE `reservaciones` (
  `ID_RESERVACION` int(10) UNSIGNED NOT NULL,
  `ID_MESA` int(10) UNSIGNED NOT NULL,
  `NOMBRE_CLIENTE` varchar(120) NOT NULL,
  `TELEFONO` varchar(30) DEFAULT NULL,
  `CANTIDAD_PERSONAS` tinyint(3) UNSIGNED NOT NULL DEFAULT 2,
  `FECHA_RESERVA` datetime NOT NULL,
  `ESTADO` enum('pendiente','confirmada','cancelada','asistio','no_show') NOT NULL DEFAULT 'pendiente',
  `NOTAS` varchar(255) DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `ID_ROL` int(10) UNSIGNED NOT NULL,
  `NOMBRE` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(150) DEFAULT NULL,
  `ACTIVO` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`ID_ROL`, `NOMBRE`, `DESCRIPCION`, `ACTIVO`) VALUES
(1, 'Administrador', 'Control total del sistema, usuarios, menú y reportes', 1),
(2, 'Mesero', 'Gestión de mesas y creación de pedidos', 1),
(3, 'Cocinero', 'Visualización y actualización del estado de preparación', 1),
(4, 'Cajero', 'Apertura/cierre de caja, facturación y cobros', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `ID_USUARIO` int(10) UNSIGNED NOT NULL,
  `ID_ROL` int(10) UNSIGNED NOT NULL,
  `NOMBRE_COMPLETO` varchar(120) NOT NULL,
  `USUARIO` varchar(60) NOT NULL,
  `PASSWORD_HASH` varchar(255) NOT NULL,
  `ACTIVO` tinyint(1) NOT NULL DEFAULT 1,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`ID_USUARIO`, `ID_ROL`, `NOMBRE_COMPLETO`, `USUARIO`, `PASSWORD_HASH`, `ACTIVO`, `CREADO_EN`) VALUES
(1, 1, 'Ana Lopez', 'alopez', '12345678', 1, '2026-11-30 18:16:20'),
(3, 1, 'devs', 'devs', '$2y$12$6BM2WQzaPj/1Pq4ulywcbuYXyWe3wklUX7zpAfeFFzjuWv1Qrx2nW', 1, '2026-11-30 18:18:20');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditoria_logs`
--
ALTER TABLE `auditoria_logs`
  ADD PRIMARY KEY (`ID_LOG`),
  ADD KEY `FK_AUDITORIA_USUARIO` (`ID_USUARIO`);

--
-- Indices de la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD PRIMARY KEY (`ID_CAJA`),
  ADD KEY `FK_CAJAS_APERTURA` (`ID_USUARIO_APERTURA`),
  ADD KEY `FK_CAJAS_CIERRE` (`ID_USUARIO_CIERRE`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`ID_CATEGORIA`),
  ADD UNIQUE KEY `NOMBRE` (`NOMBRE`);

--
-- Indices de la tabla `detalle_pedidos`
--
ALTER TABLE `detalle_pedidos`
  ADD PRIMARY KEY (`ID_DETALLE`),
  ADD KEY `FK_DETALLE_PEDIDO` (`ID_PEDIDO`),
  ADD KEY `FK_DETALLE_PLATILLO` (`ID_PLATILLO`);

--
-- Indices de la tabla `detalle_pedido_modificadores`
--
ALTER TABLE `detalle_pedido_modificadores`
  ADD PRIMARY KEY (`ID_DETALLE_MODIFICADOR`),
  ADD KEY `FK_DET_MOD_DETALLE` (`ID_DETALLE`),
  ADD KEY `FK_DET_MOD_MODIFICADOR` (`ID_MODIFICADOR`);

--
-- Indices de la tabla `facturas`
--
ALTER TABLE `facturas`
  ADD PRIMARY KEY (`ID_FACTURA`),
  ADD UNIQUE KEY `ID_PEDIDO` (`ID_PEDIDO`),
  ADD UNIQUE KEY `NUMERO_FACTURA` (`NUMERO_FACTURA`),
  ADD KEY `FK_FACTURAS_CAJA` (`ID_CAJA`),
  ADD KEY `FK_FACTURAS_CAJERO` (`ID_CAJERO`);

--
-- Indices de la tabla `mesas`
--
ALTER TABLE `mesas`
  ADD PRIMARY KEY (`ID_MESA`),
  ADD UNIQUE KEY `NUMERO_MESA` (`NUMERO_MESA`);

--
-- Indices de la tabla `modificadores`
--
ALTER TABLE `modificadores`
  ADD PRIMARY KEY (`ID_MODIFICADOR`),
  ADD UNIQUE KEY `NOMBRE` (`NOMBRE`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`ID_PAGO`),
  ADD KEY `FK_PAGOS_FACTURA` (`ID_FACTURA`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`ID_PEDIDO`),
  ADD KEY `FK_PEDIDOS_MESA` (`ID_MESA`),
  ADD KEY `FK_PEDIDOS_MESERO` (`ID_MESERO`);

--
-- Indices de la tabla `platillos`
--
ALTER TABLE `platillos`
  ADD PRIMARY KEY (`ID_PLATILLO`),
  ADD KEY `FK_PLATILLOS_CATEGORIA` (`ID_CATEGORIA`);

--
-- Indices de la tabla `reservaciones`
--
ALTER TABLE `reservaciones`
  ADD PRIMARY KEY (`ID_RESERVACION`),
  ADD KEY `FK_RESERVACIONES_MESA` (`ID_MESA`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`ID_ROL`),
  ADD UNIQUE KEY `NOMBRE` (`NOMBRE`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`ID_USUARIO`),
  ADD UNIQUE KEY `USUARIO` (`USUARIO`),
  ADD KEY `FK_USUARIOS_ROL` (`ID_ROL`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria_logs`
--
ALTER TABLE `auditoria_logs`
  MODIFY `ID_LOG` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `ID_CAJA` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `ID_CATEGORIA` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `detalle_pedidos`
--
ALTER TABLE `detalle_pedidos`
  MODIFY `ID_DETALLE` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de la tabla `detalle_pedido_modificadores`
--
ALTER TABLE `detalle_pedido_modificadores`
  MODIFY `ID_DETALLE_MODIFICADOR` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `facturas`
--
ALTER TABLE `facturas`
  MODIFY `ID_FACTURA` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `mesas`
--
ALTER TABLE `mesas`
  MODIFY `ID_MESA` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `modificadores`
--
ALTER TABLE `modificadores`
  MODIFY `ID_MODIFICADOR` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `ID_PAGO` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `ID_PEDIDO` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `platillos`
--
ALTER TABLE `platillos`
  MODIFY `ID_PLATILLO` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `reservaciones`
--
ALTER TABLE `reservaciones`
  MODIFY `ID_RESERVACION` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `ID_ROL` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `ID_USUARIO` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria_logs`
--
ALTER TABLE `auditoria_logs`
  ADD CONSTRAINT `FK_AUDITORIA_USUARIO` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID_USUARIO`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD CONSTRAINT `FK_CAJAS_APERTURA` FOREIGN KEY (`ID_USUARIO_APERTURA`) REFERENCES `usuarios` (`ID_USUARIO`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_CAJAS_CIERRE` FOREIGN KEY (`ID_USUARIO_CIERRE`) REFERENCES `usuarios` (`ID_USUARIO`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `detalle_pedidos`
--
ALTER TABLE `detalle_pedidos`
  ADD CONSTRAINT `FK_DETALLE_PEDIDO` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID_PEDIDO`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_DETALLE_PLATILLO` FOREIGN KEY (`ID_PLATILLO`) REFERENCES `platillos` (`ID_PLATILLO`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `detalle_pedido_modificadores`
--
ALTER TABLE `detalle_pedido_modificadores`
  ADD CONSTRAINT `FK_DET_MOD_DETALLE` FOREIGN KEY (`ID_DETALLE`) REFERENCES `detalle_pedidos` (`ID_DETALLE`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_DET_MOD_MODIFICADOR` FOREIGN KEY (`ID_MODIFICADOR`) REFERENCES `modificadores` (`ID_MODIFICADOR`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `facturas`
--
ALTER TABLE `facturas`
  ADD CONSTRAINT `FK_FACTURAS_CAJA` FOREIGN KEY (`ID_CAJA`) REFERENCES `cajas` (`ID_CAJA`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_FACTURAS_CAJERO` FOREIGN KEY (`ID_CAJERO`) REFERENCES `usuarios` (`ID_USUARIO`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_FACTURAS_PEDIDO` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID_PEDIDO`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `FK_PAGOS_FACTURA` FOREIGN KEY (`ID_FACTURA`) REFERENCES `facturas` (`ID_FACTURA`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `FK_PEDIDOS_MESA` FOREIGN KEY (`ID_MESA`) REFERENCES `mesas` (`ID_MESA`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_PEDIDOS_MESERO` FOREIGN KEY (`ID_MESERO`) REFERENCES `usuarios` (`ID_USUARIO`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `platillos`
--
ALTER TABLE `platillos`
  ADD CONSTRAINT `FK_PLATILLOS_CATEGORIA` FOREIGN KEY (`ID_CATEGORIA`) REFERENCES `categorias` (`ID_CATEGORIA`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `reservaciones`
--
ALTER TABLE `reservaciones`
  ADD CONSTRAINT `FK_RESERVACIONES_MESA` FOREIGN KEY (`ID_MESA`) REFERENCES `mesas` (`ID_MESA`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `FK_USUARIOS_ROL` FOREIGN KEY (`ID_ROL`) REFERENCES `roles` (`ID_ROL`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
