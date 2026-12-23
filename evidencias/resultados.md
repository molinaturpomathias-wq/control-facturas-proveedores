## Evidencias de las pruebas realizadas

### Imagen 1 – Validación de la factura F8

Se validó la factura F8 por un importe de S/ 2,200.00, correspondiente a 20 sacos de harina y 10 de azúcar. Como las cantidades y los precios eran correctos, la factura pasó al estado Habilitada.

### Imagen 2 – Registro de una factura duplicada

Se intentó registrar nuevamente la factura F8 del mismo proveedor. El sistema mostró un aviso 409 indicando que el folio ya existía, evitando que se registrara por segunda vez.

### Imagen 3 – Verificación en la base de datos

Mediante una consulta en MySQL se comprobó que solamente existía un registro de la factura F8 correspondiente al proveedor Molino del Valle.

### Imagen 4 – Reintento de confirmación

Se realizó nuevamente la confirmación utilizando la misma clave. El sistema recuperó el resultado anterior. Al modificar el contenido se obtuvo el error 409 y se mantuvieron los dos movimientos registrados.

### Imagen 5 – Consulta y descarga del reporte

Se consultó el resumen de la sede y se descargó el reporte en formato CSV. El importe habilitado fue de S/ 2,200.00 y el importe observado fue de S/ 0.00.

### Imagen 6 – Exceso de cantidad de harina

Se intentó validar una factura con 21 sacos de harina cuando solamente quedaban 20 disponibles. La factura quedó observada y se conservaron las cantidades disponibles de ambos productos.

### Imagen 7 – Diferencias en los precios

Se modificaron los precios de la harina y el azúcar manteniendo el mismo importe total. El sistema detectó ambas diferencias y registró los motivos en el historial.

### Imagen 8 – Restricción de acceso entre sedes

Se ingresó con la cuenta del contador de la sede Sur y se intentó consultar una factura de la sede Centro. El sistema mostró el aviso 403 e impidió el acceso a la información.

### Imagen 9 – Resultados generales de las pruebas

Se ejecutaron las ocho pruebas utilizando PHP y MySQL. Se comprobó la recuperación ante errores, el control de registros duplicados y la confirmación simultánea desde dos sesiones.

En la variación individual se registró la recepción de los cinco sacos restantes de harina. Esto permitió habilitar una factura de 25 sacos de harina y 10 de azúcar por un importe de S/ 2,600.00, coincidiendo con el resultado previsto.