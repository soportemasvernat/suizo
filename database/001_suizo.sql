-- Ejecutar una sola vez en bdhospital, MySQL 5.5+.
-- No modifica usuarios, legajos ni logreloj. JSON se almacena como LONGTEXT.
USE bdhospital;
CREATE TABLE IF NOT EXISTS suizo_cupos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 agente_id INT NOT NULL,
 anio SMALLINT UNSIGNED NOT NULL,
 mes TINYINT UNSIGNED NOT NULL,
 minutos_disponibles INT UNSIGNED NOT NULL DEFAULT 180,
 minutos_consumidos INT UNSIGNED NOT NULL DEFAULT 0,
 actualizado_en DATETIME NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_suizo_cupo (agente_id, anio, mes),
 CONSTRAINT fk_suizo_cupo_agente FOREIGN KEY (agente_id) REFERENCES legajos (IDRELOJ)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suizo_permisos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 agente_id INT NOT NULL,
 motivo VARCHAR(1000) NOT NULL,
 fecha DATE NOT NULL,
 hora_salida TIME NOT NULL,
 hora_llegada TIME DEFAULT NULL,
 minutos_consumidos INT UNSIGNED NOT NULL DEFAULT 0,
 estado VARCHAR(12) NOT NULL DEFAULT 'GENERADO',
 creado_por INT NOT NULL,
 actualizado_por INT NOT NULL,
 creado_en DATETIME NOT NULL,
 actualizado_en DATETIME NOT NULL,
 eliminado_en DATETIME DEFAULT NULL,
 eliminado_por INT DEFAULT NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY (id),
 KEY ix_suizo_mes (agente_id, fecha, eliminado_en),
 KEY ix_suizo_fecha (fecha, estado),
 CONSTRAINT fk_suizo_permiso_agente FOREIGN KEY (agente_id) REFERENCES legajos (IDRELOJ),
 CONSTRAINT fk_suizo_permiso_creador FOREIGN KEY (creado_por) REFERENCES usuarios (CODUSUARIO),
 CONSTRAINT fk_suizo_permiso_editor FOREIGN KEY (actualizado_por) REFERENCES usuarios (CODUSUARIO),
 CONSTRAINT fk_suizo_permiso_baja FOREIGN KEY (eliminado_por) REFERENCES usuarios (CODUSUARIO)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suizo_auditoria (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 permiso_id BIGINT UNSIGNED NOT NULL,
 usuario_id INT NOT NULL,
 accion VARCHAR(20) NOT NULL,
 fecha DATETIME NOT NULL,
 detalle_json LONGTEXT NOT NULL,
 PRIMARY KEY (id),
 KEY ix_suizo_auditoria_permiso (permiso_id, id),
 CONSTRAINT fk_suizo_audit_permiso FOREIGN KEY (permiso_id) REFERENCES suizo_permisos (id),
 CONSTRAINT fk_suizo_audit_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (CODUSUARIO)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
