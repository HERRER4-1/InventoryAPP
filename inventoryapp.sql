-- MariaDB dump 10.19  Distrib 10.4.20-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: inventoryapp
-- ------------------------------------------------------
-- Server version	10.4.20-MariaDB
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
-- Table structure for table `bajas_inventario`
--
DROP TABLE IF EXISTS `bajas_inventario`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `bajas_inventario` (
    `rowid` int (11) NOT NULL AUTO_INCREMENT,
    `codigo_producto` text NOT NULL,
    `nombre_producto` text NOT NULL,
    `numero_piezas` decimal(11, 2) NOT NULL,
    `razon_baja` text NOT NULL,
    `usuario` tinytext NOT NULL,
    `fecha` datetime NOT NULL,
    PRIMARY KEY (`rowid`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `caja`
--
DROP TABLE IF EXISTS `caja`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `caja` (
    `rowid` int (11) NOT NULL AUTO_INCREMENT,
    `caja_chica` decimal(11, 2) unsigned NOT NULL,
    `ventas` decimal(11, 2) NOT NULL,
    `gastos` decimal(11, 2) NOT NULL,
    `fecha` datetime NOT NULL,
    `no_venta` text NOT NULL,
    `usuario` tinytext NOT NULL,
    `moneda` varchar(5) NOT NULL DEFAULT 'USD',
    PRIMARY KEY (`rowid`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `creditos`
--
DROP TABLE IF EXISTS `creditos`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `creditos` (
    `delet` tinyint (11) NOT NULL,
    `numero_credito` int (11) NOT NULL,
    `nombre_cliente` text NOT NULL,
    `numero_cliente` bigint (20) DEFAULT NULL,
    `codigo_producto` text NOT NULL,
    `nombre_producto` text NOT NULL,
    `total` decimal(11, 2) NOT NULL,
    `totalR` decimal(11, 2) NOT NULL,
    `fecha` datetime NOT NULL,
    `numero_productos` decimal(11, 2) NOT NULL,
    `metodo_pago` text NOT NULL,
    `usuario` tinytext NOT NULL,
    `familia` tinytext NOT NULL,
    `utilidad` decimal(8, 2) unsigned NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `datos_empresa`
--
DROP TABLE IF EXISTS `datos_empresa`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `datos_empresa` (
    `rowid` int (11) NOT NULL AUTO_INCREMENT,
    `nombre` tinytext NOT NULL,
    `telefono` tinytext NOT NULL,
    `rfc` text DEFAULT NULL,
    `direccion` text DEFAULT NULL,
    `colonia` text DEFAULT NULL,
    `codigo_postal` tinytext DEFAULT NULL,
    PRIMARY KEY (`rowid`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `gastos`
--
DROP TABLE IF EXISTS `gastos`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `gastos` (
    `rowid` int (11) NOT NULL AUTO_INCREMENT,
    `importe` decimal(11, 2) unsigned NOT NULL,
    `concepto` text NOT NULL,
    `descripcion` text NOT NULL,
    `numero_remision` text DEFAULT NULL,
    `fecha` datetime NOT NULL,
    `usuario` tinytext NOT NULL,
    `moneda` varchar(5) NOT NULL DEFAULT 'USD',
    PRIMARY KEY (`rowid`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `inventario`
--
DROP TABLE IF EXISTS `inventario`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `inventario` (
    `rowid` int (11) NOT NULL AUTO_INCREMENT,
    `codigo` text NOT NULL,
    `nombre` text NOT NULL,
    `precio_compra` decimal(11, 2) NOT NULL,
    `precio_venta` decimal(11, 2) NOT NULL,
    `utilidad` decimal(11, 2) NOT NULL,
    `existencia` decimal(11, 2) NOT NULL,
    `unidad` varchar(20) DEFAULT 'unidad',
    `stock` decimal(11, 2) NOT NULL,
    `unidad_stock` varchar(20) DEFAULT 'unidad',
    `familia` tinytext NOT NULL,
    PRIMARY KEY (`rowid`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tasas_cambio`
--
DROP TABLE IF EXISTS `tasas_cambio`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `tasas_cambio` (
    `id` int (11) NOT NULL AUTO_INCREMENT,
    `moneda` varchar(5) NOT NULL,
    `tasa` decimal(15, 6) NOT NULL,
    `actualizado` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    `es_principal` tinyint (1) DEFAULT 0,
    `es_local` tinyint (1) DEFAULT 0,
    `api_key` varchar(255) DEFAULT '',
    `proveedor_api` varchar(50) DEFAULT 'exchangerate-api',
    PRIMARY KEY (`id`),
    UNIQUE KEY `moneda` (`moneda`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuarios`
--
DROP TABLE IF EXISTS `usuarios`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `usuarios` (
    `rowid` int (11) NOT NULL AUTO_INCREMENT,
    `nombre` tinytext NOT NULL,
    `palabra_secreta` tinytext NOT NULL,
    `administrador` tinyint(1) NOT NULL,
    PRIMARY KEY (`rowid`)
  ) ENGINE = InnoDB AUTO_INCREMENT = 2 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--
LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'admin','$2y$10$dWe7WYwT51DjgI2IYpS2fu9LmbO6QvnhKm0l3yHqUuzbsCikfk7Pu',1);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;

UNLOCK TABLES;

--
-- Table structure for table `ventas`
--
DROP TABLE IF EXISTS `ventas`;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;

CREATE TABLE
  `ventas` (
    `numero_venta` int (11) NOT NULL,
    `codigo_producto` text NOT NULL,
    `nombre_producto` text NOT NULL,
    `total` decimal(11, 2) NOT NULL,
    `precio_venta` decimal(11, 2) NOT NULL,
    `fecha` datetime NOT NULL,
    `numero_productos` decimal(11, 2) NOT NULL,
    `metodo_pago` text NOT NULL,
    `usuario` tinytext NOT NULL,
    `familia` tinytext NOT NULL,
    `utilidad` decimal(8, 2) unsigned NOT NULL,
    `moneda` varchar(10) DEFAULT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;
/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;