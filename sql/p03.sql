UPDATE detalle SET precio=CASE compra WHEN 1 THEN 7900 ELSE 6200 END WHERE factura=1 AND version=1;
