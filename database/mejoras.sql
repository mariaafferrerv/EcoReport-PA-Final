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
