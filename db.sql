CREATE DATABASE IF NOT EXISTS sistema_ventas;
USE sistema_ventas;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('admin', 'vendedor') DEFAULT 'vendedor',
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    precio_compra DECIMAL(10,2) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    proveedor VARCHAR(100),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de ventas (actualizada con usuario_id)
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    usuario_id INT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT,
    producto_id INT,
    cantidad INT,
    subtotal DECIMAL(10,2),
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
);

-- Insertar usuarios
INSERT INTO usuarios (usuario, password, nombre, rol) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador Principal', 'admin'),
('vendedor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan Pérez', 'vendedor'),
('vendedor2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'María García', 'vendedor');

-- Insertar productos
INSERT INTO productos (codigo_barras, nombre, precio_compra, precio, stock, proveedor) VALUES
('7501001234567', 'Coca Cola 600ml', 0.50, 0.80, 50, 'Coca Cola Company'),
('7502009876543', 'Pan Blanco Bimbo', 1.00, 1.50, 30, 'Bimbo'),
('7503001112224', 'Galletas Oreo', 0.80, 1.20, 40, 'Oreo'),
('7504005556667', 'Leche Entera 1L', 1.20, 1.80, 25, 'Lacteos S.A.'),
('7505007778889', 'Arroz 1kg', 1.80, 2.50, 40, 'Arrocera Nacional'),
('7506003334445', 'Aceite Vegetal 1L', 2.00, 3.00, 20, 'Aceites S.A.');

-- Insertar ventas de ejemplo
INSERT INTO ventas (fecha, total, usuario_id) VALUES 
('2024-01-15 09:30:00', 4.10, 2),
('2024-01-15 11:15:00', 6.30, 3),
('2024-01-16 14:20:00', 3.80, 2),
('2024-01-16 16:45:00', 8.50, 3),
('2024-01-17 10:00:00', 2.50, 2);

-- Insertar detalles de ventas
INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, subtotal) VALUES
(1, 1, 2, 1.60), (1, 2, 1, 1.50), (1, 3, 1, 1.00),
(2, 1, 3, 2.40), (2, 4, 1, 1.80), (2, 5, 1, 2.50),
(3, 2, 1, 1.50), (3, 3, 1, 1.20), (3, 6, 1, 3.00),
(4, 1, 2, 1.60), (4, 5, 2, 5.00), (4, 6, 1, 3.00),
(5, 3, 2, 2.40);