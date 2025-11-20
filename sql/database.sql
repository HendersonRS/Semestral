-- ================================
-- EXAMEN PARCIAL 2.1 - BASE DE DATOS COMPLETA
-- ================================

CREATE DATABASE IF NOT EXISTS mantenimiento;
USE mantenimiento;

-- TABLA DE USUARIOS
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL,
  contrasena VARCHAR(255) NOT NULL
);

INSERT INTO usuarios (usuario, contrasena)
VALUES ('admin', 'admin123');

-- TABLA DE SERVICIOS / EQUIPOS
CREATE TABLE IF NOT EXISTS servicios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha_ingreso DATE NOT NULL,
  equipo VARCHAR(100) NOT NULL,
  marca VARCHAR(100),
  serie VARCHAR(100),
  tipo_servicio VARCHAR(100) NOT NULL,
  fecha_salida DATE,
  costo_inicial DECIMAL(10,2),
  costo_final DECIMAL(10,2),
  observacion TEXT
);

INSERT INTO servicios (
  fecha_ingreso, equipo, marca, serie, tipo_servicio,
  fecha_salida, costo_inicial, costo_final, observacion
) VALUES
('2025-11-01','Compresor industrial','ACME','SER-001','Mantenimiento preventivo',NULL,150.00,NULL,'Revisión inicial'),
('2025-11-02','Motor hidráulico','Bosch','HDX-22','Reparación correctiva',NULL,300.00,NULL,'Reparación parcial');

-- TABLA DE MANTENIMIENTOS
CREATE TABLE IF NOT EXISTS mantenimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  servicio_id INT NOT NULL,
  tipo_mantenimiento ENUM('PREDICTIVO','PREVENTIVO','CORRECTIVO') NOT NULL,
  estado ENUM('POR_HACER','EN_ESPERA_MATERIAL','EN_REVISION','TERMINADA') NOT NULL,
  progreso TINYINT UNSIGNED DEFAULT 0,
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);

INSERT INTO mantenimientos (servicio_id, tipo_mantenimiento, estado, progreso)
VALUES
(1, 'PREVENTIVO', 'EN_REVISION', 40),
(2, 'CORRECTIVO', 'POR_HACER', 0);

-- TABLA DE EVENTOS (CALENDARIO)
CREATE TABLE IF NOT EXISTS calendario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  servicio_id INT,
  fecha_evento DATE NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  descripcion TEXT,
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);

INSERT INTO calendario (servicio_id, fecha_evento, titulo, descripcion)
VALUES
(1, '2025-11-12', 'Revisión del compresor', 'Mantenimiento preventivo programado'),
(2, '2025-11-15', 'Entrega del motor', 'Finalización de mantenimiento correctivo');
