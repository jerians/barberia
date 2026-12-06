SET NAMES utf8mb4;

DROP DATABASE IF EXISTS barberapp;
CREATE DATABASE barberapp CHARACTER SET utf8mb4;
USE barberapp;

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    correo     VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(100) NOT NULL
);

CREATE TABLE clientes (
    id_cliente     INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(100) NOT NULL,
    telefono       VARCHAR(9) NOT NULL UNIQUE,
    fecha_registro DATE NOT NULL,
    preferencias   VARCHAR(255)
);

CREATE TABLE barberos (
    id_barbero INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL
);

CREATE TABLE servicios (
    id_servicio INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    precio      INT NOT NULL,
    duracion    INT NOT NULL    -- minutos
);

CREATE TABLE citas (
    id_cita     INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente  INT NOT NULL,
    id_barbero  INT NOT NULL,
    id_servicio INT NOT NULL,
    fecha       DATE NOT NULL,
    hora        VARCHAR(5) NOT NULL,
    estado      VARCHAR(20) NOT NULL,
    FOREIGN KEY (id_cliente)  REFERENCES clientes(id_cliente),
    FOREIGN KEY (id_barbero)  REFERENCES barberos(id_barbero),
    FOREIGN KEY (id_servicio) REFERENCES servicios(id_servicio)
);

CREATE TABLE productos (
    id_producto   INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL UNIQUE,
    categoria     VARCHAR(20) NOT NULL,
    precio_compra INT NOT NULL,
    precio_venta  INT NOT NULL,
    cantidad      INT NOT NULL,
    stock_minimo  INT NOT NULL
);

CREATE TABLE movimientos (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    fecha         DATE NOT NULL,
    tipo          VARCHAR(10) NOT NULL,
    descripcion   VARCHAR(255) NOT NULL,
    monto         INT NOT NULL,
    id_cita       INT NULL,
    id_producto   INT NULL,
    FOREIGN KEY (id_cita)     REFERENCES citas(id_cita) ON DELETE SET NULL,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE SET NULL
);

-- datos de prueba

INSERT INTO usuarios (nombre, correo, password) VALUES
('Administrador', 'admin@barberapp.com', '123456');

INSERT INTO barberos (nombre) VALUES
('Carlos Mora'), ('Andrés Solís'), ('Diego Vargas');

INSERT INTO servicios (nombre, precio, duracion) VALUES
('Corte clásico', 6000, 30), ('Corte + barba', 9000, 60), ('Arreglo de barba', 4000, 30), ('Corte infantil', 5000, 30);

INSERT INTO clientes (nombre, telefono, fecha_registro, preferencias) VALUES
('José Ramírez',   '8888-1234', CURDATE() - INTERVAL 40 DAY, 'Degradado bajo.'),
('Luis Fernández', '8777-4567', CURDATE() - INTERVAL 25 DAY, 'Siempre pide a Carlos.'),
('Marco Jiménez',  '8666-7890', CURDATE() - INTERVAL 10 DAY, 'Piel sensible.'),
('Daniel Castro',  '8555-2468', CURDATE() - INTERVAL 3 DAY,  '');

INSERT INTO productos (nombre, categoria, precio_compra, precio_venta, cantidad, stock_minimo) VALUES
('Cera para cabello',   'Venta',       2500, 4500, 12, 5),
('Aceite para barba',   'Venta',       3000, 5500, 4,  5),
('Shampoo',             'Venta',       2000, 3800, 8,  3),
('Navajas desechables', 'Uso interno', 150,  0,    40, 20),
('After shave',         'Uso interno', 3500, 0,    2,  2);

INSERT INTO citas (id_cliente, id_barbero, id_servicio, fecha, hora, estado) VALUES
(1, 1, 1, CURDATE(),                   '09:00', 'Finalizada'),
(2, 1, 2, CURDATE(),                   '10:00', 'Pendiente'),
(3, 2, 3, CURDATE(),                   '10:00', 'Pendiente'),
(4, 3, 1, CURDATE(),                   '15:00', 'Pendiente'),
(1, 2, 2, CURDATE() - INTERVAL 7 DAY,  '11:00', 'Finalizada'),
(2, 1, 1, CURDATE() - INTERVAL 3 DAY,  '16:00', 'Finalizada');

INSERT INTO movimientos (fecha, tipo, descripcion, monto, id_cita, id_producto) VALUES
(CURDATE(),                   'Ingreso', 'Cita: Corte clásico - José Ramírez',   6000,  1,    NULL),
(CURDATE() - INTERVAL 1 DAY,  'Gasto',   'Recibo de luz',                        18000, NULL, NULL),
(CURDATE() - INTERVAL 3 DAY,  'Ingreso', 'Cita: Corte clásico - Luis Fernández', 6000,  6,    NULL),
(CURDATE() - INTERVAL 7 DAY,  'Ingreso', 'Cita: Corte + barba - José Ramírez',   9000,  5,    NULL),
(CURDATE() - INTERVAL 12 DAY, 'Gasto',   'Compra de navajas',                    6000,  NULL, 4);