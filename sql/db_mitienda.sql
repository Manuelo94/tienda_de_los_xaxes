-- --------------------------------------------------------
-- Base de datos: db_mitienda
-- Proyecto: Tienda virtual "Los Xaxes"
-- Autores: Samuel Gómez Lechiguero y Manuel Castaño Cuerda
-- --------------------------------------------------------
-- Este script crea la base de datos desde cero e inserta
-- solo los datos necesarios para ejecutar y probar la tienda.
-- Incluye: categorías, productos (con stock), cupones y
-- cuentas de demostración (admin y cliente).
-- No incluye pedidos de prueba: se generan al comprar.
-- --------------------------------------------------------

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Reiniciar la base de datos (evita errores de FK al importar)
-- --------------------------------------------------------
DROP DATABASE IF EXISTS `db_mitienda`;
CREATE DATABASE `db_mitienda` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_mitienda`;

-- --------------------------------------------------------
-- Tabla: usuarios
-- Guarda las cuentas de acceso (cliente y administrador).
-- La contraseña se almacena como hash (password_hash de PHP).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL DEFAULT '',
  `rol` enum('cliente','admin') NOT NULL DEFAULT 'cliente',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clientes_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Cuentas de demostración (contraseñas ficticias, solo para pruebas):
--   admin@losxaxes.local / admin1234  (rol administrador)
--   ana@gmail.com        / Ana1234    (rol cliente)
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol`) VALUES
(1, 'Ana García', 'ana@gmail.com', '$2y$10$1WWjOa5SNhhZqfyXLBbb1OXbQ9oOY8ene7XSexnmQRIFNF78F/Eoq', 'cliente'),
(2, 'Administrador', 'admin@losxaxes.local', '$2y$10$JkiY/PvctkTuGjWZGcZR9eDljuMbhYtuSaGRuzbNc9nCoh1h9iJCa', 'admin');

-- --------------------------------------------------------
-- Tabla: categorias
-- Agrupa los productos del catálogo.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categorias`;
CREATE TABLE `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categorias` (`id`, `nombre`, `slug`) VALUES
(1, 'Ropa', 'ropa'),
(2, 'Accesorios', 'accesorios'),
(3, 'Hogar y Tech', 'hogar-y-tech');

-- --------------------------------------------------------
-- Tabla: productos
-- Catálogo de la tienda. "stock" indica las unidades disponibles.
-- stock = 0 significa producto agotado (no se puede comprar).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `productos`;
CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `referencia` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `precio_rebajado` decimal(10,2) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `valoracion` decimal(2,1) DEFAULT 5.0,
  `imagen` varchar(255) DEFAULT 'default.jpg',
  `categoria_id` int(11) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `referencia` (`referencia`),
  KEY `idx_categoria_id` (`categoria_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `productos` (`id`, `referencia`, `nombre`, `precio`, `precio_rebajado`, `descripcion`, `valoracion`, `imagen`, `categoria_id`, `stock`) VALUES
(1, 'XAX-001', 'Camiseta Básica Los Xaxes', 19.99, NULL, 'Camiseta de algodón peinado 100% con logo serigrafiado en el pecho.', 4.5, 'camiseta.jpg', 1, 8),
(2, 'XAX-002', 'Sudadera Oversize con Capucha', 44.95, 34.99, 'Sudadera con forro polar interior, corte holgado y bolsillo tipo canguro.', 5.0, 'sudadera.jpg', 1, 12),
(3, 'XAX-003', 'Gorra Snapback Edición Limitada', 22.50, NULL, 'Gorra ajustable de 6 paneles con visera plana y bordado 3D.', 3.8, 'gorra.jpg', 2, 15),
(4, 'XAX-004', 'Mochila Urbana Resistente al Agua', 59.90, 49.00, 'Mochila ergonómica de 20 litros con compartimento acolchado para portátil de 15 pulgadas.', 4.7, 'mochila.jpg', 2, 6),
(5, 'XAX-005', 'Taza Térmica de Acero Inoxidable', 16.00, NULL, 'Mantiene bebidas frías por 12 horas o calientes por 6 horas. Capacidad de 450 ml.', 4.2, 'taza.jpg', 3, 20),
(6, 'XAX-006', 'Pantalón Jogger Deportivo', 38.00, 29.50, 'Pantalón jogger cómodo con cintura elástica, cordón ajustable y puños acanalados.', 4.0, 'jogger.jpg', 1, 10),
(7, 'XAX-007', 'Calcetines Tobilleros Pack x3', 12.00, 8.99, 'Pack de 3 pares de calcetines elásticos reforzados en talón y puntera.', 4.8, 'calcetines.jpg', 1, 30),
(8, 'XAX-008', 'Carcasa Rígida para Móvil', 15.00, NULL, 'Funda de policarbonato antigolpes con acabado mate de alta resistencia.', 3.5, 'carcasa.jpg', 3, 0);
-- Nota: XAX-008 tiene stock 0 para poder probar el aviso de "Agotado"
-- y la reposición de stock desde el panel de administración.

-- --------------------------------------------------------
-- Tabla: cupones
-- Códigos de descuento validados en servidor.
-- tipo: "porcentaje" (%) o "fijo" (euros).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cupones`;
CREATE TABLE `cupones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `tipo` enum('porcentaje','fijo') NOT NULL DEFAULT 'porcentaje',
  `valor` decimal(10,2) NOT NULL,
  `minimo_compra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `usos_maximos` int(11) DEFAULT NULL,
  `usos_actuales` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `cupones` (`id`, `codigo`, `tipo`, `valor`, `minimo_compra`, `fecha_inicio`, `fecha_fin`, `usos_maximos`, `usos_actuales`, `activo`) VALUES
(1, 'XAXES10', 'porcentaje', 10.00, 20.00, '2026-12-14', '2027-12-14', 100, 0, 1),
(2, 'ENVIOFREE', 'fijo', 5.00, 15.00, '2026-12-14', '2027-12-14', 1, 0, 1);

-- --------------------------------------------------------
-- Tabla: pedidos
-- Cabecera del pedido. Se crea al tramitar el checkout.
-- estado: pendiente_pago, confirmado, enviado, entregado,
--         cancelado, pago_error.
-- pago_estado: pendiente, pagado, cancelado, error.
-- stock_devuelto: evita devolver el stock reservado dos veces.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pedidos`;
CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` varchar(30) NOT NULL DEFAULT 'pendiente',
  `metodo_pago` varchar(30) NOT NULL,
  `pago_estado` varchar(30) NOT NULL DEFAULT 'no_iniciado',
  `pago_referencia` varchar(100) DEFAULT NULL,
  `pago_mensaje` varchar(255) DEFAULT NULL,
  `nombre_envio` varchar(100) NOT NULL,
  `apellidos_envio` varchar(150) NOT NULL,
  `email_envio` varchar(150) NOT NULL,
  `direccion_envio` varchar(255) NOT NULL,
  `cp_envio` varchar(10) NOT NULL,
  `ciudad_envio` varchar(100) NOT NULL,
  `telefono_envio` varchar(30) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `subtotal_pedido` decimal(10,2) DEFAULT NULL,
  `descuento_cupon` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cupon_codigo` varchar(50) DEFAULT NULL,
  `stock_devuelto` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- (Sin pedidos de prueba: se crean al completar una compra.)

-- --------------------------------------------------------
-- Tabla: lineas_pedido
-- Detalle de cada pedido (producto, talla, cantidad y precio).
-- Se guarda una copia del nombre/precio para conservar el histórico.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lineas_pedido`;
CREATE TABLE `lineas_pedido` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pedido_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `nombre_producto` varchar(150) NOT NULL,
  `talla` varchar(20) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pedido` (`pedido_id`),
  CONSTRAINT `fk_lineas_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- (Sin líneas de pedido: se crean junto con el pedido.)

-- --------------------------------------------------------
-- Ajuste de contadores AUTO_INCREMENT
-- --------------------------------------------------------
ALTER TABLE `usuarios` AUTO_INCREMENT = 3;
ALTER TABLE `categorias` AUTO_INCREMENT = 4;
ALTER TABLE `productos` AUTO_INCREMENT = 9;
ALTER TABLE `cupones` AUTO_INCREMENT = 3;
ALTER TABLE `pedidos` AUTO_INCREMENT = 1;
ALTER TABLE `lineas_pedido` AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Fin del script
-- --------------------------------------------------------
