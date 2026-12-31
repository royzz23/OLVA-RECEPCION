CREATE DATABASE IF NOT EXISTS olva_recepcion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE olva_recepcion;

CREATE TABLE sedes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE usuarios (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sede_id INT UNSIGNED NOT NULL,
 nombre VARCHAR(100) NOT NULL,
 cuenta VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 rol ENUM('OPERADOR','SUPERVISOR','AUDITOR') NOT NULL,
 activo BOOLEAN NOT NULL DEFAULT TRUE,
 FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;
CREATE TABLE envios (
 id VARCHAR(20) PRIMARY KEY,
 sede_destino_id INT UNSIGNED NOT NULL,
 estado ENUM('EN_TRANSITO','INCOMPLETO','DISPONIBLE') NOT NULL DEFAULT 'EN_TRANSITO',
 FOREIGN KEY (sede_destino_id) REFERENCES sedes(id)
) ENGINE=InnoDB;
CREATE TABLE sacas (
 id VARCHAR(20) PRIMARY KEY,
 sede_destino_id INT UNSIGNED NOT NULL,
 estado ENUM('EN_TRANSITO','CERRADA','CERRADA_OBSERVACION') NOT NULL DEFAULT 'EN_TRANSITO',
 cerrada_en DATETIME NULL,
 FOREIGN KEY (sede_destino_id) REFERENCES sedes(id)
) ENGINE=InnoDB;
CREATE TABLE paquetes (
 id VARCHAR(20) PRIMARY KEY,
 envio_id VARCHAR(20) NOT NULL,
 saca_id VARCHAR(20) NOT NULL,
 estado ENUM('EN_TRANSITO','RECIBIDO_AGENCIA') NOT NULL DEFAULT 'EN_TRANSITO',
 recibido_en DATETIME NULL,
 KEY idx_paquetes_saca (saca_id,id),
 KEY idx_paquetes_envio (envio_id,id),
 FOREIGN KEY (envio_id) REFERENCES envios(id),
 FOREIGN KEY (saca_id) REFERENCES sacas(id)
) ENGINE=InnoDB;
CREATE TABLE solicitudes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 saca_id VARCHAR(20) NOT NULL UNIQUE,
 sede_id INT UNSIGNED NOT NULL,
 autor_id INT UNSIGNED NOT NULL,
 version_actual INT UNSIGNED NOT NULL,
 estado ENUM('EN_REVISION','DEVUELTA','CONFIRMADA') NOT NULL,
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (saca_id) REFERENCES sacas(id),
 FOREIGN KEY (sede_id) REFERENCES sedes(id),
 FOREIGN KEY (autor_id) REFERENCES usuarios(id),
 KEY idx_solicitudes_sede (sede_id,estado)
) ENGINE=InnoDB;
CREATE TABLE versiones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 solicitud_id BIGINT UNSIGNED NOT NULL,
 numero INT UNSIGNED NOT NULL,
 accion ENUM('PROPUESTA','REENVIO','DEVOLUCION','CONFIRMACION') NOT NULL,
 actor_id INT UNSIGNED NOT NULL,
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 motivo VARCHAR(500) NULL,
 resultado JSON NULL,
 UNIQUE KEY uq_version (solicitud_id,numero),
 KEY idx_version_fecha (fecha),
 FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id),
 FOREIGN KEY (actor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
CREATE TABLE version_detalles (
 version_id BIGINT UNSIGNED NOT NULL,
 paquete_id VARCHAR(20) NOT NULL,
 envio_id VARCHAR(20) NOT NULL,
 estado_original ENUM('EN_TRANSITO','RECIBIDO_AGENCIA') NOT NULL,
 presente BOOLEAN NOT NULL,
 resultado ENUM('PROPUESTO','RECIBIDO_AGENCIA','FALTANTE') NOT NULL,
 PRIMARY KEY (version_id,paquete_id),
 FOREIGN KEY (version_id) REFERENCES versiones(id),
 FOREIGN KEY (paquete_id) REFERENCES paquetes(id),
 FOREIGN KEY (envio_id) REFERENCES envios(id)
) ENGINE=InnoDB;
CREATE TABLE recepciones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 paquete_id VARCHAR(20) NOT NULL UNIQUE,
 version_id BIGINT UNSIGNED NOT NULL,
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (paquete_id) REFERENCES paquetes(id),
 FOREIGN KEY (version_id) REFERENCES versiones(id)
) ENGINE=InnoDB;
CREATE TABLE incidencias (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 paquete_id VARCHAR(20) NOT NULL,
 version_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('FALTANTE') NOT NULL DEFAULT 'FALTANTE',
 estado ENUM('ABIERTA','RESUELTA') NOT NULL DEFAULT 'ABIERTA',
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_incidencia (version_id,paquete_id,tipo),
 FOREIGN KEY (paquete_id) REFERENCES paquetes(id),
 FOREIGN KEY (version_id) REFERENCES versiones(id)
) ENGINE=InnoDB;
CREATE TABLE idempotencias (
 cuenta_id INT UNSIGNED NOT NULL,
 clave VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 solicitud_id BIGINT UNSIGNED NOT NULL,
 version_entrada INT UNSIGNED NOT NULL,
 accion VARCHAR(25) NOT NULL,
 hash_contenido CHAR(64) NOT NULL,
 comprobante JSON NOT NULL,
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (cuenta_id,clave),
 FOREIGN KEY (cuenta_id) REFERENCES usuarios(id),
 FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id)
) ENGINE=InnoDB;
-- La pertenencia de un detalle de versión es inmutable.
DELIMITER $$
CREATE TRIGGER trg_detalle_propietario BEFORE UPDATE ON version_detalles FOR EACH ROW
BEGIN
 IF OLD.version_id <> NEW.version_id OR OLD.paquete_id <> NEW.paquete_id OR OLD.envio_id <> NEW.envio_id THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede transferir un detalle histórico';
 END IF;
END$$
DELIMITER ;
