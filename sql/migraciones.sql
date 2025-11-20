-- Usar la BD
CREATE DATABASE IF NOT EXISTS mantenimiento;
USE mantenimiento;

-- Tabla de trabajos (para filtrar y replicar)
CREATE TABLE IF NOT EXISTS trabajos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(120) NOT NULL,
  descripcion TEXT,
  tipo VARCHAR(60) NOT NULL,         -- preventivo, correctivo, predictivo, otro
  estado ENUM('por hacer','en espera','en revisión','terminada') DEFAULT 'por hacer',
  fecha DATE NOT NULL,
  costo DECIMAL(10,2) DEFAULT NULL,
  evidencia_url VARCHAR(255) DEFAULT NULL, -- ruta de imagen/pdf subida
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Índices para filtros
CREATE INDEX idx_trabajos_tipo ON trabajos(tipo);
CREATE INDEX idx_trabajos_estado ON trabajos(estado);
CREATE INDEX idx_trabajos_fecha ON trabajos(fecha);

-- Logs simples del chatbot
CREATE TABLE IF NOT EXISTS chat_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(80) DEFAULT 'anon',
  pregunta TEXT NOT NULL,
  respuesta TEXT NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
