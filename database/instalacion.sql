-- Instalación no destructiva de EcoReport PA.
CREATE DATABASE IF NOT EXISTS ecoreport CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecoreport;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('usuario','admin') NOT NULL DEFAULT 'usuario',
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) AUTO_INCREMENT = 1000;

CREATE TABLE IF NOT EXISTS reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    categoria ENUM('basura','aire','agua','otra') NOT NULL,
    descripcion TEXT NOT NULL,
    foto VARCHAR(255) NOT NULL,
    lat DECIMAL(9,6) NOT NULL,
    lng DECIMAL(9,6) NOT NULL,
    estado ENUM('pendiente','validado','rechazado') NOT NULL DEFAULT 'pendiente',
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) AUTO_INCREMENT = 1000;

CREATE TABLE IF NOT EXISTS permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NOT NULL
);

CREATE TABLE IF NOT EXISTS rol_permisos (
    rol ENUM('usuario','admin') NOT NULL,
    permiso_id INT NOT NULL,
    PRIMARY KEY (rol, permiso_id),
    FOREIGN KEY (permiso_id) REFERENCES permisos(id)
);

INSERT IGNORE INTO permisos (codigo, descripcion) VALUES
('ver_mapa', 'Ver el mapa con los reportes validados'),
('crear_reporte', 'Generar un reporte desde el mapa'),
('ver_pendientes', 'Ver la lista de reportes pendientes'),
('validar_reporte', 'Validar un reporte para publicarlo en el mapa'),
('rechazar_reporte', 'Rechazar un reporte');

INSERT IGNORE INTO rol_permisos (rol, permiso_id)
SELECT 'usuario', id FROM permisos
WHERE codigo IN ('ver_mapa', 'crear_reporte');

INSERT IGNORE INTO rol_permisos (rol, permiso_id)
SELECT 'admin', id FROM permisos
WHERE codigo IN ('ver_mapa', 'ver_pendientes', 'validar_reporte', 'rechazar_reporte');

-- Actualización no destructiva de EcoReport PA. Puede repetirse.
USE ecoreport;
CREATE TABLE IF NOT EXISTS moderacion_reportes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporte_id INT NOT NULL,
 administrador_id INT NOT NULL,
 accion ENUM('aprobar','rechazar','retirar') NOT NULL,
 motivo VARCHAR(500) NOT NULL DEFAULT '',
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_moderacion_reporte (reporte_id,id),
 FOREIGN KEY (reporte_id) REFERENCES reportes(id) ON DELETE CASCADE,
 FOREIGN KEY (administrador_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS seguridad_usuarios (
 usuario_id INT PRIMARY KEY,
 suspendido TINYINT(1) NOT NULL DEFAULT 0,
 motivo_suspension VARCHAR(500) DEFAULT NULL,
 suspendido_en DATETIME DEFAULT NULL,
 version_sesion INT UNSIGNED NOT NULL DEFAULT 0,
 codigo_recuperacion_hash CHAR(64) DEFAULT NULL,
 codigo_expira DATETIME DEFAULT NULL,
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS limites_acceso (
 clave CHAR(64) PRIMARY KEY,
 intentos INT UNSIGNED NOT NULL,
 vence DATETIME NOT NULL,
 INDEX idx_limites_vence (vence)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
