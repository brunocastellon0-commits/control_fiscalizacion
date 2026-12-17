-- MySQL dump 10.13  Distrib 9.7.0, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: control_fiscalizacion
-- ------------------------------------------------------
-- Server version	9.7.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '4764b9e7-3e79-11f1-b336-00ff98138502:1-135919';

--
-- Current Database: `control_fiscalizacion`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `control_fiscalizacion` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `control_fiscalizacion`;

--
-- Table structure for table `actuados`
--

DROP TABLE IF EXISTS `actuados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `actuados` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `catalogo_actuado_id` smallint unsigned NOT NULL,
  `usuario_id` bigint unsigned DEFAULT NULL,
  `fecha_hora` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado_anterior_id` smallint unsigned DEFAULT NULL,
  `estado_nuevo_id` smallint unsigned NOT NULL,
  `contenido` json NOT NULL,
  `actuado_referencia_id` bigint unsigned DEFAULT NULL,
  `ip_origen` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `revisado_por` bigint unsigned DEFAULT NULL,
  `revisado_en` timestamp NULL DEFAULT NULL,
  `hash_actuado` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hash_anterior` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `actuados_catalogo_actuado_id_foreign` (`catalogo_actuado_id`),
  KEY `actuados_usuario_id_foreign` (`usuario_id`),
  KEY `actuados_estado_anterior_id_foreign` (`estado_anterior_id`),
  KEY `actuados_estado_nuevo_id_foreign` (`estado_nuevo_id`),
  KEY `actuados_actuado_referencia_id_foreign` (`actuado_referencia_id`),
  KEY `idx_actuados_exp_fecha` (`expediente_id`,`fecha_hora`),
  KEY `actuados_revisado_por_foreign` (`revisado_por`),
  CONSTRAINT `actuados_actuado_referencia_id_foreign` FOREIGN KEY (`actuado_referencia_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `actuados_catalogo_actuado_id_foreign` FOREIGN KEY (`catalogo_actuado_id`) REFERENCES `catalogo_actuados` (`id`),
  CONSTRAINT `actuados_estado_anterior_id_foreign` FOREIGN KEY (`estado_anterior_id`) REFERENCES `catalogo_estados` (`id`),
  CONSTRAINT `actuados_estado_nuevo_id_foreign` FOREIGN KEY (`estado_nuevo_id`) REFERENCES `catalogo_estados` (`id`),
  CONSTRAINT `actuados_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`),
  CONSTRAINT `actuados_revisado_por_foreign` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `actuados_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `actuados`
--

LOCK TABLES `actuados` WRITE;
/*!40000 ALTER TABLE `actuados` DISABLE KEYS */;
/*!40000 ALTER TABLE `actuados` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actuados_hash_before_insert` BEFORE INSERT ON `actuados` FOR EACH ROW BEGIN
    DECLARE v_hash_prev CHAR(64);

    SELECT id INTO @lock_dummy
    FROM expedientes
    WHERE id = NEW.expediente_id
    FOR UPDATE;

    SELECT hash_actuado INTO v_hash_prev
    FROM actuados
    WHERE expediente_id = NEW.expediente_id
    ORDER BY fecha_hora DESC, id DESC
    LIMIT 1;

    SET NEW.hash_anterior = v_hash_prev;

    SET NEW.hash_actuado = SHA2(
        CONCAT(
            IFNULL(v_hash_prev, ''),
            CAST(NEW.expediente_id AS CHAR),
            CAST(NEW.catalogo_actuado_id AS CHAR),
            IFNULL(CAST(NEW.usuario_id AS CHAR), 'SYSTEM'),
            CAST(NEW.fecha_hora AS CHAR),
            CAST(NEW.contenido AS CHAR)
        ),
        256
    );
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actuados_inmutable_update` BEFORE UPDATE ON `actuados` FOR EACH ROW BEGIN
    IF NEW.id <> OLD.id
        OR NEW.expediente_id <> OLD.expediente_id
        OR NEW.catalogo_actuado_id <> OLD.catalogo_actuado_id
        OR NOT (NEW.usuario_id <=> OLD.usuario_id)
        OR NEW.fecha_hora <> OLD.fecha_hora
        OR NOT (NEW.estado_anterior_id <=> OLD.estado_anterior_id)
        OR NEW.estado_nuevo_id <> OLD.estado_nuevo_id
        OR NOT (NEW.contenido <=> OLD.contenido)
        OR NOT (NEW.actuado_referencia_id <=> OLD.actuado_referencia_id)
        OR NOT (NEW.ip_origen <=> OLD.ip_origen)
        OR NOT (NEW.hash_actuado <=> OLD.hash_actuado)
        OR NOT (NEW.hash_anterior <=> OLD.hash_anterior)
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'OPERACIÓN NO PERMITIDA: Los actuados son inmutables por mandato institucional (RN-01). Solo el visto de revisado puede registrarse.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actuados_inmutable_delete` BEFORE DELETE ON `actuados` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'OPERACIÓN NO PERMITIDA: El borrado físico de actuados está prohibido por la Restricción Legal Crítica.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `adjuntos`
--

DROP TABLE IF EXISTS `adjuntos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `adjuntos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actuado_id` bigint unsigned NOT NULL,
  `requisito_id` bigint unsigned DEFAULT NULL,
  `nombre_original` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `finalidad` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ruta_almacenamiento` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `hash_sha256` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tamanio_bytes` bigint unsigned DEFAULT NULL,
  `subido_por` bigint unsigned NOT NULL,
  `subido_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `adjuntos_actuado_id_foreign` (`actuado_id`),
  KEY `adjuntos_subido_por_foreign` (`subido_por`),
  KEY `adjuntos_requisito_id_foreign` (`requisito_id`),
  CONSTRAINT `adjuntos_actuado_id_foreign` FOREIGN KEY (`actuado_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `adjuntos_requisito_id_foreign` FOREIGN KEY (`requisito_id`) REFERENCES `catalogo_requisitos` (`id`),
  CONSTRAINT `adjuntos_subido_por_foreign` FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `adjuntos`
--

LOCK TABLES `adjuntos` WRITE;
/*!40000 ALTER TABLE `adjuntos` DISABLE KEYS */;
/*!40000 ALTER TABLE `adjuntos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `asignaciones`
--

DROP TABLE IF EXISTS `asignaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asignaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `usuario_id` bigint unsigned NOT NULL,
  `rol_id` smallint unsigned NOT NULL,
  `actuado_origen_id` bigint unsigned NOT NULL,
  `fecha_asignacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  `activa_key` bigint unsigned GENERATED ALWAYS AS (if((`activa` = 1),`expediente_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_asignacion_activa` (`activa_key`),
  KEY `asignaciones_rol_id_foreign` (`rol_id`),
  KEY `asignaciones_actuado_origen_id_foreign` (`actuado_origen_id`),
  KEY `idx_asignaciones_exp_activa` (`expediente_id`,`activa`),
  KEY `idx_asignaciones_activa_usuario` (`usuario_id`,`activa`,`fecha_asignacion`),
  CONSTRAINT `asignaciones_actuado_origen_id_foreign` FOREIGN KEY (`actuado_origen_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `asignaciones_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`),
  CONSTRAINT `asignaciones_rol_id_foreign` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `asignaciones_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asignaciones`
--

LOCK TABLES `asignaciones` WRITE;
/*!40000 ALTER TABLE `asignaciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `asignaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria_usuarios`
--

DROP TABLE IF EXISTS `auditoria_usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria_usuarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned NOT NULL,
  `usuario_objetivo_id` bigint unsigned NOT NULL,
  `accion` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_origen` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `auditoria_usuarios_admin_id_foreign` (`admin_id`),
  KEY `auditoria_usuarios_usuario_objetivo_id_foreign` (`usuario_objetivo_id`),
  CONSTRAINT `auditoria_usuarios_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `auditoria_usuarios_usuario_objetivo_id_foreign` FOREIGN KEY (`usuario_objetivo_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria_usuarios`
--

LOCK TABLES `auditoria_usuarios` WRITE;
/*!40000 ALTER TABLE `auditoria_usuarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `auditoria_usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel-cache-94d92f976fd06fd3e8cf53ec4e03d646','i:1;',1797438497),('laravel-cache-94d92f976fd06fd3e8cf53ec4e03d646:timer','i:1797438497;',1797438497),('laravel-cache-e7cf66797159dc3cd3e85f72e15bb551','i:1;',1797445792),('laravel-cache-e7cf66797159dc3cd3e85f72e15bb551:timer','i:1797445792;',1797445792);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalogo_actuado_roles`
--

DROP TABLE IF EXISTS `catalogo_actuado_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalogo_actuado_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `catalogo_actuado_id` smallint unsigned NOT NULL,
  `rol_id` smallint unsigned NOT NULL,
  `reglamento_id` smallint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cat_act_roles_act_rol_reg_unique` (`catalogo_actuado_id`,`rol_id`,`reglamento_id`),
  KEY `catalogo_actuado_roles_rol_id_foreign` (`rol_id`),
  KEY `catalogo_actuado_roles_reglamento_id_foreign` (`reglamento_id`),
  CONSTRAINT `catalogo_actuado_roles_catalogo_actuado_id_foreign` FOREIGN KEY (`catalogo_actuado_id`) REFERENCES `catalogo_actuados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `catalogo_actuado_roles_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `catalogo_actuado_roles_rol_id_foreign` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalogo_actuado_roles`
--

LOCK TABLES `catalogo_actuado_roles` WRITE;
/*!40000 ALTER TABLE `catalogo_actuado_roles` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalogo_actuado_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalogo_actuados`
--

DROP TABLE IF EXISTS `catalogo_actuados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalogo_actuados` (
  `id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fase` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol_id` smallint unsigned DEFAULT NULL,
  `reglamento_id` smallint unsigned DEFAULT NULL,
  `estado_origen_id` smallint unsigned DEFAULT NULL,
  `estado_destino_id` smallint unsigned DEFAULT NULL,
  `es_automatico` tinyint(1) NOT NULL DEFAULT '0',
  `requiere_adjunto` tinyint(1) NOT NULL DEFAULT '0',
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalogo_actuados_codigo_unique` (`codigo`),
  KEY `catalogo_actuados_rol_id_foreign` (`rol_id`),
  KEY `catalogo_actuados_reglamento_id_foreign` (`reglamento_id`),
  KEY `catalogo_actuados_estado_origen_id_foreign` (`estado_origen_id`),
  KEY `catalogo_actuados_estado_destino_id_foreign` (`estado_destino_id`),
  CONSTRAINT `catalogo_actuados_estado_destino_id_foreign` FOREIGN KEY (`estado_destino_id`) REFERENCES `catalogo_estados` (`id`),
  CONSTRAINT `catalogo_actuados_estado_origen_id_foreign` FOREIGN KEY (`estado_origen_id`) REFERENCES `catalogo_estados` (`id`),
  CONSTRAINT `catalogo_actuados_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`),
  CONSTRAINT `catalogo_actuados_rol_id_foreign` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalogo_actuados`
--

LOCK TABLES `catalogo_actuados` WRITE;
/*!40000 ALTER TABLE `catalogo_actuados` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalogo_actuados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalogo_estados`
--

DROP TABLE IF EXISTS `catalogo_estados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalogo_estados` (
  `id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_padre_id` smallint unsigned DEFAULT NULL,
  `es_final` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `es_critico` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalogo_estados_codigo_unique` (`codigo`),
  KEY `catalogo_estados_estado_padre_id_foreign` (`estado_padre_id`),
  CONSTRAINT `catalogo_estados_estado_padre_id_foreign` FOREIGN KEY (`estado_padre_id`) REFERENCES `catalogo_estados` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalogo_estados`
--

LOCK TABLES `catalogo_estados` WRITE;
/*!40000 ALTER TABLE `catalogo_estados` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalogo_estados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalogo_requisitos`
--

DROP TABLE IF EXISTS `catalogo_requisitos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalogo_requisitos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reglamento_id` smallint unsigned NOT NULL,
  `descripcion` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `orden` smallint NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `es_critico` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `catalogo_requisitos_reglamento_id_foreign` (`reglamento_id`),
  CONSTRAINT `catalogo_requisitos_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalogo_requisitos`
--

LOCK TABLES `catalogo_requisitos` WRITE;
/*!40000 ALTER TABLE `catalogo_requisitos` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalogo_requisitos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evaluaciones_admisibilidad`
--

DROP TABLE IF EXISTS `evaluaciones_admisibilidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluaciones_admisibilidad` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `requisito_id` bigint unsigned NOT NULL,
  `operador_id` bigint unsigned DEFAULT NULL,
  `cumple` tinyint(1) NOT NULL,
  `actuado_id` bigint unsigned NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `evaluaciones_admisibilidad_expediente_id_foreign` (`expediente_id`),
  KEY `evaluaciones_admisibilidad_requisito_id_foreign` (`requisito_id`),
  KEY `evaluaciones_admisibilidad_actuado_id_foreign` (`actuado_id`),
  KEY `evaluaciones_admisibilidad_operador_id_foreign` (`operador_id`),
  CONSTRAINT `evaluaciones_admisibilidad_actuado_id_foreign` FOREIGN KEY (`actuado_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `evaluaciones_admisibilidad_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`),
  CONSTRAINT `evaluaciones_admisibilidad_operador_id_foreign` FOREIGN KEY (`operador_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `evaluaciones_admisibilidad_requisito_id_foreign` FOREIGN KEY (`requisito_id`) REFERENCES `catalogo_requisitos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluaciones_admisibilidad`
--

LOCK TABLES `evaluaciones_admisibilidad` WRITE;
/*!40000 ALTER TABLE `evaluaciones_admisibilidad` DISABLE KEYS */;
/*!40000 ALTER TABLE `evaluaciones_admisibilidad` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expedientes`
--

DROP TABLE IF EXISTS `expedientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expedientes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nured_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expediente_padre_id` bigint unsigned DEFAULT NULL,
  `via` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_hoja_ruta` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `naturaleza` enum('JURISDICCIONAL','ADMINISTRATIVA') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reglamento_id` smallint unsigned NOT NULL,
  `estado_actual_id` smallint unsigned NOT NULL,
  `resumen_hechos` text COLLATE utf8mb4_unicode_ci,
  `fecha_ingreso` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `creado_por` bigint unsigned NOT NULL,
  `boleta_apertura_path` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ficha_sorteo_path` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expedientes_nurej_code_unique` (`nured_code`),
  KEY `expedientes_creado_por_foreign` (`creado_por`),
  KEY `expedientes_reglamento_id_foreign` (`reglamento_id`),
  KEY `idx_expedientes_estado` (`estado_actual_id`),
  KEY `idx_expedientes_via` (`via`),
  KEY `idx_expedientes_estado_ingreso` (`estado_actual_id`,`fecha_ingreso`),
  KEY `idx_expedientes_padre` (`expediente_padre_id`),
  CONSTRAINT `expedientes_creado_por_foreign` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `expedientes_estado_actual_id_foreign` FOREIGN KEY (`estado_actual_id`) REFERENCES `catalogo_estados` (`id`),
  CONSTRAINT `expedientes_expediente_padre_id_foreign` FOREIGN KEY (`expediente_padre_id`) REFERENCES `expedientes` (`id`),
  CONSTRAINT `expedientes_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expedientes`
--

LOCK TABLES `expedientes` WRITE;
/*!40000 ALTER TABLE `expedientes` DISABLE KEYS */;
/*!40000 ALTER TABLE `expedientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feriados`
--

DROP TABLE IF EXISTS `feriados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feriados` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `descripcion` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ambito` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NACIONAL',
  PRIMARY KEY (`id`),
  UNIQUE KEY `feriados_fecha_unique` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feriados`
--

LOCK TABLES `feriados` WRITE;
/*!40000 ALTER TABLE `feriados` DISABLE KEYS */;
/*!40000 ALTER TABLE `feriados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impugnaciones`
--

DROP TABLE IF EXISTS `impugnaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `impugnaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `actuado_rechazo_id` bigint unsigned NOT NULL,
  `fecha_presentacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_limite_resolucion` date NOT NULL,
  `resultado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDIENTE',
  `actuado_resolucion_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `impugnaciones_expediente_id_foreign` (`expediente_id`),
  KEY `impugnaciones_actuado_rechazo_id_foreign` (`actuado_rechazo_id`),
  KEY `impugnaciones_actuado_resolucion_id_foreign` (`actuado_resolucion_id`),
  CONSTRAINT `impugnaciones_actuado_rechazo_id_foreign` FOREIGN KEY (`actuado_rechazo_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `impugnaciones_actuado_resolucion_id_foreign` FOREIGN KEY (`actuado_resolucion_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `impugnaciones_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `impugnaciones`
--

LOCK TABLES `impugnaciones` WRITE;
/*!40000 ALTER TABLE `impugnaciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `impugnaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_12_16_130231_create_reglamento_auditorias_table',1),(2,'2026_12_16_130232_ampliar_parametros_plazo_para_modo_calculo',2),(3,'2026_12_16_130232_ampliar_plazos_con_snapshot_normativo',3),(4,'2026_12_16_130232_ampliar_catalogo_estados_para_administracion',4),(5,'2026_12_16_130232_ampliar_reglamentos_para_ciclo_vida_normativo',4);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nured_sequences`
--

DROP TABLE IF EXISTS `nured_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nured_sequences` (
  `anio` smallint unsigned NOT NULL,
  `correlativo` bigint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nured_sequences`
--

LOCK TABLES `nured_sequences` WRITE;
/*!40000 ALTER TABLE `nured_sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `nured_sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parametros_plazo`
--

DROP TABLE IF EXISTS `parametros_plazo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `parametros_plazo` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reglamento_id` smallint unsigned NOT NULL,
  `tipo_plazo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtipo` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `modo_calculo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DIAS_HABILES',
  `dias_habiles` smallint DEFAULT NULL,
  `base_legal` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `config` json DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_parametro_regla` (`reglamento_id`,`tipo_plazo`,`subtipo`),
  CONSTRAINT `parametros_plazo_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parametros_plazo`
--

LOCK TABLES `parametros_plazo` WRITE;
/*!40000 ALTER TABLE `parametros_plazo` DISABLE KEYS */;
/*!40000 ALTER TABLE `parametros_plazo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `partes`
--

DROP TABLE IF EXISTS `partes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `partes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_completo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `documento_identidad` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cargo_institucion` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actuado_origen_id` bigint unsigned DEFAULT NULL,
  `vigente_desde` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `vigente_hasta` timestamp NULL DEFAULT NULL,
  `es_version_actual` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `partes_actuado_origen_id_foreign` (`actuado_origen_id`),
  KEY `idx_partes_expediente` (`expediente_id`,`es_version_actual`),
  CONSTRAINT `partes_actuado_origen_id_foreign` FOREIGN KEY (`actuado_origen_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `partes_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `partes`
--

LOCK TABLES `partes` WRITE;
/*!40000 ALTER TABLE `partes` DISABLE KEYS */;
/*!40000 ALTER TABLE `partes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plazos`
--

DROP TABLE IF EXISTS `plazos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plazos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `tipo_plazo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parametro_plazo_id` bigint unsigned DEFAULT NULL,
  `reglamento_version_id` smallint unsigned DEFAULT NULL,
  `dias_habiles_otorgados` smallint NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_limite` date NOT NULL,
  `fecha_limite_origen` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CALCULADO',
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VIGENTE',
  `fecha_pausa` date DEFAULT NULL,
  `fecha_reanudacion` date DEFAULT NULL,
  `fuera_de_plazo` tinyint(1) NOT NULL DEFAULT '0',
  `config_snapshot` json DEFAULT NULL,
  `actuado_disparador_id` bigint unsigned NOT NULL,
  `actuado_cierre_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `plazos_parametro_plazo_id_foreign` (`parametro_plazo_id`),
  KEY `plazos_actuado_disparador_id_foreign` (`actuado_disparador_id`),
  KEY `plazos_actuado_cierre_id_foreign` (`actuado_cierre_id`),
  KEY `idx_plazos_expediente_estado` (`expediente_id`,`estado`,`fecha_limite`),
  KEY `plazos_reglamento_version_id_foreign` (`reglamento_version_id`),
  CONSTRAINT `plazos_actuado_cierre_id_foreign` FOREIGN KEY (`actuado_cierre_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `plazos_actuado_disparador_id_foreign` FOREIGN KEY (`actuado_disparador_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `plazos_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`),
  CONSTRAINT `plazos_parametro_plazo_id_foreign` FOREIGN KEY (`parametro_plazo_id`) REFERENCES `parametros_plazo` (`id`),
  CONSTRAINT `plazos_reglamento_version_id_foreign` FOREIGN KEY (`reglamento_version_id`) REFERENCES `reglamentos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plazos`
--

LOCK TABLES `plazos` WRITE;
/*!40000 ALTER TABLE `plazos` DISABLE KEYS */;
/*!40000 ALTER TABLE `plazos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reglamento_auditorias`
--

DROP TABLE IF EXISTS `reglamento_auditorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reglamento_auditorias` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reglamento_id` smallint unsigned NOT NULL,
  `usuario_id` bigint unsigned NOT NULL,
  `accion` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_anterior` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_nuevo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `datos_antes` json DEFAULT NULL,
  `datos_despues` json DEFAULT NULL,
  `documento_nombre_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documento_sha256` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_origen` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `reglamento_auditorias_usuario_id_foreign` (`usuario_id`),
  KEY `reglamento_auditorias_reglamento_id_created_at_index` (`reglamento_id`,`created_at`),
  CONSTRAINT `reglamento_auditorias_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `reglamento_auditorias_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reglamento_auditorias`
--

LOCK TABLES `reglamento_auditorias` WRITE;
/*!40000 ALTER TABLE `reglamento_auditorias` DISABLE KEYS */;
/*!40000 ALTER TABLE `reglamento_auditorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reglamentos`
--

DROP TABLE IF EXISTS `reglamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reglamentos` (
  `id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1.0',
  `vigente_desde` date NOT NULL,
  `vigente_hasta` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `estado_publicacion` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BORRADOR',
  `publicado_at` timestamp NULL DEFAULT NULL,
  `publicado_por` bigint unsigned DEFAULT NULL,
  `rol_sorteo_id` smallint unsigned DEFAULT NULL,
  `documento_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documento_nombre_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documento_mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documento_tamano_bytes` bigint unsigned DEFAULT NULL,
  `documento_sha256` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documento_subido_at` timestamp NULL DEFAULT NULL,
  `documento_subido_por` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reglamentos_codigo_version_unique` (`codigo`,`version`),
  KEY `reglamentos_publicado_por_foreign` (`publicado_por`),
  KEY `reglamentos_documento_subido_por_foreign` (`documento_subido_por`),
  CONSTRAINT `reglamentos_documento_subido_por_foreign` FOREIGN KEY (`documento_subido_por`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `reglamentos_publicado_por_foreign` FOREIGN KEY (`publicado_por`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reglamentos`
--

LOCK TABLES `reglamentos` WRITE;
/*!40000 ALTER TABLE `reglamentos` DISABLE KEYS */;
/*!40000 ALTER TABLE `reglamentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'ENCARGADA','Encargada','Responsable de la unidad de fiscalización'),(2,'VENTANILLA','Ventanilla','Registra la apertura de causas y consulta su historial'),(3,'TECNICO','Técnico','Técnico de fiscalización'),(4,'AUD_JURIDICO','Auditor Jurídico','Auditoría jurídica'),(5,'AUD_FINANCIERO','Auditor Financiero','Auditoría financiera'),(6,'ADMIN','Administrador','Administración del sistema'),(7,'FUNCIONARIO_TRANSPARENCIA','Funcionario de Transparencia','Recibe y consulta expedientes remitidos a la Unidad de Transparencia'),(8,'FUNCIONARIO_SUMARIANTE','Funcionario de la Autoridad Sumariante','Recibe y consulta expedientes remitidos a la Autoridad Sumariante'),(9,'FUNCIONARIO_JUZGADO_DISCIPLINARIO','Funcionario del Juzgado Disciplinario','Recibe y consulta expedientes remitidos al Juzgado Disciplinario');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sesiones_acceso`
--

DROP TABLE IF EXISTS `sesiones_acceso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sesiones_acceso` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned NOT NULL,
  `ip_origen` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `logout_at` timestamp NULL DEFAULT NULL,
  `exitoso` tinyint(1) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sesiones_acceso_usuario_id_foreign` (`usuario_id`),
  CONSTRAINT `sesiones_acceso_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sesiones_acceso`
--

LOCK TABLES `sesiones_acceso` WRITE;
/*!40000 ALTER TABLE `sesiones_acceso` DISABLE KEYS */;
INSERT INTO `sesiones_acceso` VALUES (1,6,'127.0.0.1','2026-12-16 16:27:17',NULL,1);
/*!40000 ALTER TABLE `sesiones_acceso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('06uzKxTW429chNq2kCHIHqLrGJIBMh1v6WKyGmwU',6,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJ1bG9JU25vV2pIVzhYV0ZKaExIOXdxVXQxbFhhSEdKSjlKQmtxZVNIIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvbG9jYWxob3N0OjgwMDBcL2FkbWluaXN0cmFkb3JcL2FjdHVhZG9zIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC9sb2NhbGhvc3Q6ODAwMFwvYXBpXC9ub3RpZmljYWNpb25lc1wvcmVzdW1lbiIsInJvdXRlIjpudWxsfSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6NiwicGFzc3dvcmRfaGFzaF93ZWIiOiJkMjU1OWI4N2RjOWRiMzNhMjE1ZTk0N2M5YTMzZTc5MDNmZTQyNjc0ZjFiODQxN2VmNmNkYmUyZmEwMTU1ZDYxIn0=',1797445732);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sorteo_pesos`
--

DROP TABLE IF EXISTS `sorteo_pesos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sorteo_pesos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned NOT NULL,
  `reglamento_id` smallint unsigned NOT NULL,
  `peso` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuario_reglamento` (`usuario_id`,`reglamento_id`),
  KEY `sorteo_pesos_reglamento_id_foreign` (`reglamento_id`),
  CONSTRAINT `sorteo_pesos_reglamento_id_foreign` FOREIGN KEY (`reglamento_id`) REFERENCES `reglamentos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sorteo_pesos_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sorteo_pesos`
--

LOCK TABLES `sorteo_pesos` WRITE;
/*!40000 ALTER TABLE `sorteo_pesos` DISABLE KEYS */;
/*!40000 ALTER TABLE `sorteo_pesos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suspensiones_plazo`
--

DROP TABLE IF EXISTS `suspensiones_plazo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suspensiones_plazo` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `motivo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `creado_por` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `suspensiones_plazo_creado_por_foreign` (`creado_por`),
  CONSTRAINT `suspensiones_plazo_creado_por_foreign` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suspensiones_plazo`
--

LOCK TABLES `suspensiones_plazo` WRITE;
/*!40000 ALTER TABLE `suspensiones_plazo` DISABLE KEYS */;
/*!40000 ALTER TABLE `suspensiones_plazo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transferencias`
--

DROP TABLE IF EXISTS `transferencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transferencias` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `unidad_destino` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actuado_remision_id` bigint unsigned NOT NULL,
  `actuado_recepcion_id` bigint unsigned DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDIENTE',
  PRIMARY KEY (`id`),
  KEY `transferencias_expediente_id_foreign` (`expediente_id`),
  KEY `transferencias_actuado_remision_id_foreign` (`actuado_remision_id`),
  KEY `transferencias_actuado_recepcion_id_foreign` (`actuado_recepcion_id`),
  CONSTRAINT `transferencias_actuado_recepcion_id_foreign` FOREIGN KEY (`actuado_recepcion_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `transferencias_actuado_remision_id_foreign` FOREIGN KEY (`actuado_remision_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `transferencias_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transferencias`
--

LOCK TABLES `transferencias` WRITE;
/*!40000 ALTER TABLE `transferencias` DISABLE KEYS */;
/*!40000 ALTER TABLE `transferencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transferencias_unidad`
--

DROP TABLE IF EXISTS `transferencias_unidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transferencias_unidad` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expediente_id` bigint unsigned NOT NULL,
  `unidad_id` bigint unsigned NOT NULL,
  `tipo` enum('REMISION','RECEPCION') COLLATE utf8mb4_unicode_ci NOT NULL,
  `actuado_id` bigint unsigned DEFAULT NULL,
  `motivo` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado_previo_id` smallint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_transferencias_unidad_expediente` (`expediente_id`),
  KEY `idx_transferencias_unidad_unidad` (`unidad_id`),
  KEY `idx_transferencias_unidad_tipo` (`tipo`),
  KEY `transferencias_unidad_actuado_id_foreign` (`actuado_id`),
  KEY `transferencias_unidad_estado_previo_id_foreign` (`estado_previo_id`),
  CONSTRAINT `transferencias_unidad_actuado_id_foreign` FOREIGN KEY (`actuado_id`) REFERENCES `actuados` (`id`),
  CONSTRAINT `transferencias_unidad_estado_previo_id_foreign` FOREIGN KEY (`estado_previo_id`) REFERENCES `catalogo_estados` (`id`),
  CONSTRAINT `transferencias_unidad_expediente_id_foreign` FOREIGN KEY (`expediente_id`) REFERENCES `expedientes` (`id`),
  CONSTRAINT `transferencias_unidad_unidad_id_foreign` FOREIGN KEY (`unidad_id`) REFERENCES `unidades` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transferencias_unidad`
--

LOCK TABLES `transferencias_unidad` WRITE;
/*!40000 ALTER TABLE `transferencias_unidad` DISABLE KEYS */;
/*!40000 ALTER TABLE `transferencias_unidad` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `unidades`
--

DROP TABLE IF EXISTS `unidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `unidades` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unidades_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `unidades`
--

LOCK TABLES `unidades` WRITE;
/*!40000 ALTER TABLE `unidades` DISABLE KEYS */;
INSERT INTO `unidades` VALUES (1,'CONTROL_Y_FISCALIZACION','Control y Fiscalización','CONTROL_Y_FISCALIZACION',1,'2026-12-16 16:20:29','2026-12-16 16:20:29'),(2,'TRANSPARENCIA','Unidad de Transparencia (Ley N° 974)','TRANSPARENCIA',1,'2026-12-16 16:20:29','2026-12-16 16:20:29'),(3,'AUTORIDAD_SUMARIANTE','Autoridad Sumariante','AUTORIDAD_SUMARIANTE',1,'2026-12-16 16:20:29','2026-12-16 16:20:29'),(4,'JUZGADO_DISCIPLINARIO','Juzgado Disciplinario','JUZGADO_DISCIPLINARIO',1,'2026-12-16 16:20:29','2026-12-16 16:20:29'),(5,'REPRESENTACION_DISTRITAL','Representación Distrital','REPRESENTACION_DISTRITAL',1,'2026-12-16 16:20:29','2026-12-16 16:20:29');
/*!40000 ALTER TABLE `unidades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ci` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombres` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cargo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol_id` smallint unsigned NOT NULL,
  `unidad_id` bigint unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuarios_ci_unique` (`ci`),
  UNIQUE KEY `usuarios_username_unique` (`username`),
  KEY `usuarios_rol_id_foreign` (`rol_id`),
  KEY `usuarios_unidad_id_foreign` (`unidad_id`),
  CONSTRAINT `usuarios_rol_id_foreign` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `usuarios_unidad_id_foreign` FOREIGN KEY (`unidad_id`) REFERENCES `unidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'1000001','Ana','Encargada','Encargada','encargada01','$2y$12$Y8ZG4nPplfpcgbZFQQ2Mj.0nGWWuv220kB.EUOWcROWV5E1760wha',1,1,1,'2026-12-16 16:20:30','2026-12-16 16:20:30'),(2,'1000002','Ventura','Ventanilla','Ventanilla','ventanilla01','$2y$12$9vq0j4WhVFqlrmfWiHNOOeDqCVG7dxCjYBTPMqFRbmsi86KKM7MrG',2,1,1,'2026-12-16 16:20:30','2026-12-16 16:20:30'),(3,'1000003','Luis','Tecnico','Técnico','tecnico01','$2y$12$x4YWFi2a1aLnxL0svpOS9.hntuqholTis4rAWqN.LgAGMQCitRZlq',3,1,1,'2026-12-16 16:20:30','2026-12-16 16:20:30'),(4,'1000004','Maria','Auditor Juridico','Auditor Jurídico','aud_juridico01','$2y$12$YBJ/TJ3lCrwYlw7fPpYs6eHMpOzrmFh5VxJGJ3CumVMskdOS4mCSa',4,1,1,'2026-12-16 16:20:30','2026-12-16 16:20:30'),(5,'1000005','Carlos','Auditor Financiero','Auditor Financiero','aud_financiero01','$2y$12$x6HW16ueYnEDuSIdiXENmOxFnEue4L2RdAxFIyhjJaoRDajSpnYUy',5,1,1,'2026-12-16 16:20:31','2026-12-16 16:20:31'),(6,'1000006','Admin','Sistema','Administrador','admin01','$2y$12$eClknc/0qeD/rGZDiIKnUOf8IHtapqEYTfPQ6FosE0iUKdSSufk5q',6,1,1,'2026-12-16 16:20:31','2026-12-16 16:20:31'),(7,'1000007','Teresa','Transparencia','Funcionario','transparencia01','$2y$12$MrCSUQp45jJKJ.zYgxEPZe6Y0ssndg2UhVnRL5ivGIZ1iGnbJfJtu',7,2,1,'2026-12-16 16:20:31','2026-12-16 16:20:31'),(8,'1000008','Samuel','Sumariante','Funcionario','sumariante01','$2y$12$2c1NvR4tjrpQ6SALx3i2w.cNNEKrPQEEl4ZW0evgtiC9O/SpwfbWC',8,3,1,'2026-12-16 16:20:31','2026-12-16 16:20:31'),(9,'1000009','Jorge','Juzgado Disciplinario','Funcionario','juzgado01','$2y$12$vG63huRCZG6CkKWZfjIciOfV.5WcOwQNS1AQ8nDPu0HuQGgp3tMuq',9,4,1,'2026-12-16 16:20:32','2026-12-16 16:20:32');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
SET @@SESSION.SQL_LOG_BIN = @MYSQLDUMP_TEMP_LOG_BIN;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16 22:23:32
