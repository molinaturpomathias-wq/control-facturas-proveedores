CREATE TABLE IF NOT EXISTS recepciones_extra (
 documento VARCHAR(20) PRIMARY KEY, compra INT NOT NULL, aceptadas INT NOT NULL,
 fecha DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(compra) REFERENCES compras(id)
) ENGINE=InnoDB;
START TRANSACTION;
INSERT INTO recepciones_extra(documento,compra,aceptadas) VALUES ('REC-02',1,5);
UPDATE compras c JOIN recepciones_extra r ON c.id=r.compra
SET c.aceptado=c.aceptado+r.aceptadas WHERE r.documento='REC-02';
UPDATE detalle SET cantidad=25 WHERE factura=1 AND compra=1 AND version=1;
COMMIT;
