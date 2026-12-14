-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_mitienda
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Borrar la BD destino para evitar conflictos de claves for?neas
DROP DATABASE IF EXISTS `db_mitienda`;

-- Current Database: `db_mitienda`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `db_mitienda` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `db_mitienda`;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,'Ropa','ropa'),(2,'Accesorios','accesorios'),(3,'Hogar y Tech','hogar-y-tech');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cupones`
--

DROP TABLE IF EXISTS `cupones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cupones`
--

LOCK TABLES `cupones` WRITE;
/*!40000 ALTER TABLE `cupones` DISABLE KEYS */;
INSERT INTO `cupones` VALUES (1,'XAXES10','porcentaje',10.00,20.00,'2026-12-14','2027-12-14',100,0,1,'2026-12-14 12:36:00'),(2,'ENVIOFREE','fijo',5.00,15.00,'2026-12-14','2027-12-14',1,0,1,'2026-12-14 12:36:00');
/*!40000 ALTER TABLE `cupones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lineas_pedido`
--

DROP TABLE IF EXISTS `lineas_pedido`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lineas_pedido`
--

LOCK TABLES `lineas_pedido` WRITE;
/*!40000 ALTER TABLE `lineas_pedido` DISABLE KEYS */;
INSERT INTO `lineas_pedido` VALUES (1,1,1,'Camiseta Básica Los Xaxes','M',1,19.99,19.99),(2,1,6,'Pantalón Jogger Deportivo','M',1,29.50,29.50),(3,2,6,'Pantalón Jogger Deportivo','L',1,29.50,29.50),(4,3,1,'Camiseta Básica Los Xaxes','UNICA',1,19.99,19.99),(5,4,1,'Camiseta Básica Los Xaxes','UNICA',1,19.99,19.99);
/*!40000 ALTER TABLE `lineas_pedido` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pedidos`
--

DROP TABLE IF EXISTS `pedidos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pedidos`
--

LOCK TABLES `pedidos` WRITE;
/*!40000 ALTER TABLE `pedidos` DISABLE KEYS */;
INSERT INTO `pedidos` VALUES (1,1,'2026-12-14 11:25:37','entregado','bizum','no_iniciado',NULL,NULL,'Ana','García','ana@gmail.com','Calle Hellin, 9','28001','Albacete','634588234',49.49,NULL,0.00,NULL,1),(2,1,'2026-12-14 12:21:32','confirmado','tarjeta','pagado','SIM-0F0BC8E72D','Pago confirmado por la pasarela simulada (sandbox).','Ana','García','ana@gmail.com','calle Hellin, 23','13600','Albacete','666666666',29.50,NULL,0.00,NULL,1),(3,1,'2026-12-14 12:24:48','pago_error','paypal','error','SIM-82CB5013FA','La pasarela simulada devolvió un error en el pago.','Ana','García','ana@gmail.com','Calle hellin, 87','13600','Albacete','666666666',19.99,NULL,0.00,NULL,1),(4,1,'2026-12-14 12:25:29','confirmado','bizum','pagado','SIM-5C2A364744','Pago confirmado por la pasarela simulada (sandbox).','Samuel','Lechiguero','ana@gmail.com','Calle Menor','13600','Alcázar de San Juan','666666666',19.99,NULL,0.00,NULL,1);
/*!40000 ALTER TABLE `pedidos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'XAX-001','Camiseta Básica Los Xaxes',19.99,NULL,'Camiseta de algodón peinado 100% con logo serigrafiado en el pecho.',4.5,'camiseta.jpg',1,8),(2,'XAX-002','Sudadera Oversize con Capucha',44.95,34.99,'Sudadera con forro polar interior, corte holgado y bolsillo tipo canguro.',5.0,'sudadera.jpg',1,12),(3,'XAX-003','Gorra Snapback Edición Limitada',22.50,NULL,'Gorra ajustable de 6 paneles con visera plana y bordado 3D.',3.8,'gorra.jpg',2,15),(4,'XAX-004','Mochila Urbana Resistente al Agua',59.90,49.00,'Mochila ergonómica de 20 litros con compartimento acolchado para portátil de 15 pulgadas.',4.7,'mochila.jpg',2,6),(5,'XAX-005','Taza Térmica de Acero Inoxidable',16.00,NULL,'Mantiene bebidas frías por 12 horas o calientes por 6 horas. Capacidad de 450 ml.',4.2,'taza.jpg',3,20),(6,'XAX-006','Pantalón Jogger Deportivo',38.00,29.50,'Pantalón jogger cómodo con cintura elástica, cordón ajustable y puños acanalados.',4.0,'jogger.jpg',1,10),(7,'XAX-007','Calcetines Tobilleros Pack x3',12.00,8.99,'Pack de 3 pares de calcetines elásticos reforzados en talón y puntera.',4.8,'calcetines.jpg',1,30),(8,'XAX-008','Carcasa Rígida para Móvil',15.00,NULL,'Funda de policarbonato antigolpes con acabado mate de alta resistencia.',3.5,'carcasa.jpg',3,0);
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL DEFAULT '',
  `rol` enum('cliente','admin') NOT NULL DEFAULT 'cliente',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clientes_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Ana García','ana@gmail.com','$2y$10$1WWjOa5SNhhZqfyXLBbb1OXbQ9oOY8ene7XSexnmQRIFNF78F/Eoq','cliente'),(6,'Administrador','admin@losxaxes.local','$2y$10$JkiY/PvctkTuGjWZGcZR9eDljuMbhYtuSaGRuzbNc9nCoh1h9iJCa','admin'),(15,'jorge','jorge@gmail.com','$2y$10$Ns2MTMEijp5gCNgYONJcS.y8zmevIV3l6mKI2Aw9lpsJarHfPGwYS','cliente'),(16,'Manuel','manuel@gmail.com','$2y$10$XRKpgYybg85c7UEDPqeY0etfwDkk8lxY0RSLsr1mJnuwTkozXJ/Bu','cliente');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'db_mitienda'
--

--
-- Dumping routines for database 'db_mitienda'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14 19:19:48
