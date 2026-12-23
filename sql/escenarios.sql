-- Solo en la base temporal recién creada por pruebas/ejecutar.php.
START TRANSACTION;
DELETE FROM movimientos WHERE factura=1 AND version>1;
UPDATE facturas SET estado='En revisión', version=1 WHERE id=1;
UPDATE compras SET aceptado=25,habilitado=5 WHERE id=1;
UPDATE compras SET aceptado=10,habilitado=0 WHERE id=2;
UPDATE detalle SET cantidad=20,precio=8000 WHERE factura=1 AND compra=1 AND version=1;
UPDATE detalle SET cantidad=10,precio=6000 WHERE factura=1 AND compra=2 AND version=1;
COMMIT;
