CREATE DATABASE IF NOT EXISTS facturas07_final CHARACTER SET utf8mb4;
USE facturas07_final;
SET NAMES utf8mb4;
CREATE TABLE cuentas (
 id INT PRIMARY KEY, usuario VARCHAR(32) UNIQUE NOT NULL, clave VARCHAR(255) NOT NULL,
 rol ENUM('Digitador','Contador','Auditoría') NOT NULL, sede ENUM('Centro','Sur') NOT NULL
) ENGINE=InnoDB;
CREATE TABLE compras (
 id INT PRIMARY KEY, sede VARCHAR(12) NOT NULL, proveedor VARCHAR(80) NOT NULL,
 producto VARCHAR(60) NOT NULL, precio INT UNSIGNED NOT NULL, pedido INT UNSIGNED NOT NULL,
 aceptado INT UNSIGNED NOT NULL, habilitado INT UNSIGNED NOT NULL,
 CHECK (habilitado <= LEAST(pedido,aceptado))
) ENGINE=InnoDB;
CREATE TABLE facturas (
 id INT AUTO_INCREMENT PRIMARY KEY, sede VARCHAR(12) NOT NULL, proveedor VARCHAR(80) NOT NULL,
 folio VARCHAR(24) NOT NULL, autor INT NOT NULL, version INT NOT NULL DEFAULT 1,
 estado ENUM('En revisión','Devuelta','Habilitada','Observada') NOT NULL DEFAULT 'En revisión',
 UNIQUE(proveedor,folio), FOREIGN KEY (autor) REFERENCES cuentas(id)
) ENGINE=InnoDB;
CREATE TABLE detalle (
 factura INT NOT NULL, version INT NOT NULL, compra INT NOT NULL,
 cantidad INT NOT NULL CHECK(cantidad>0), precio INT NOT NULL CHECK(precio>0),
 PRIMARY KEY(factura,version,compra), FOREIGN KEY(factura) REFERENCES facturas(id),
 FOREIGN KEY(compra) REFERENCES compras(id)
) ENGINE=InnoDB;
CREATE TABLE movimientos (
 id INT AUTO_INCREMENT PRIMARY KEY, factura INT NOT NULL, version INT NOT NULL,
 cuenta INT NOT NULL, fecha DATETIME DEFAULT CURRENT_TIMESTAMP, accion VARCHAR(32) NOT NULL,
 nota TEXT NOT NULL, importe BIGINT NOT NULL DEFAULT 0,
 clave CHAR(32) UNIQUE, huella CHAR(64), UNIQUE(factura,version),
 FOREIGN KEY(factura) REFERENCES facturas(id), FOREIGN KEY(cuenta) REFERENCES cuentas(id)
) ENGINE=InnoDB;
SET @p='$2y$12$ud2Ry7aTZBzOLn6u3MOfyuRaFMYdJdEiaLfXcj9getlgklBIQKgBS';
INSERT INTO cuentas VALUES
(1,'digitador',@p,'Digitador','Centro'),(2,'contador',@p,'Contador','Centro'),
(3,'auditor',@p,'Auditoría','Centro'),(4,'contador2',@p,'Contador','Centro'),
(5,'digitador_sur',@p,'Digitador','Sur'),(6,'contador_sur',@p,'Contador','Sur'),
(7,'auditor_sur',@p,'Auditoría','Sur');
INSERT INTO compras VALUES
(1,'Centro','Molino del Valle','Harina',8000,30,25,5),
(2,'Centro','Molino del Valle','Azúcar',6000,10,10,0),
(3,'Sur','Molino del Sur','Harina',8000,30,25,5),
(4,'Sur','Molino del Sur','Azúcar',6000,10,10,0);
INSERT INTO facturas (sede,proveedor,folio,autor) VALUES ('Centro','Molino del Valle','F8',1);
INSERT INTO detalle VALUES (1,1,1,20,8000),(1,1,2,10,6000);
INSERT INTO movimientos(factura,version,cuenta,accion,nota) VALUES(1,1,1,'En revisión','Solicitud enviada con dos productos.');
CREATE PROCEDURE resumen(IN lugar VARCHAR(12), IN inicio DATE, IN fin DATE)
SELECT f.folio,m.fecha,m.accion,m.importe FROM movimientos m JOIN facturas f ON f.id=m.factura
WHERE f.sede=lugar AND m.fecha>=inicio AND m.fecha<DATE_ADD(fin,INTERVAL 1 DAY)
AND m.accion IN ('Habilitada','Observada') ORDER BY m.id;
