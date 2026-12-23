# Registro de pruebas de F8

Los resultados reales, la fecha, la versión del motor y el commit probado se registran en [resultados.md](evidencias/resultados.md). El segundo commit incorpora los resultados del primero. Los importes se expresan en soles. El programa detiene la ejecución ante una diferencia.

Se parte de F8 en revisión, versión 1, enviada por digitador. Cada escenario independiente restaura los datos con [escenarios.sql](sql/escenarios.sql). P04 y P07 continúan P01. Cada solicitud de confirmación lleva una clave de envío propia, salvo los reintentos intencionales.

| Caso | Cuenta y pasos | Resultado esperado | Consulta |
|---|---|---|---|
| P01 | contador valida 20 sacos de harina a S/ 80 y 10 de azúcar a S/ 60. auditor exporta el día de la prueba. | Habilitada por S/ 2200. Ambos cupos quedan en cero. | A, B, D |
| P02 | contador valida 21 sacos de harina y 10 de azúcar. | Observada por S/ 2280. Quedan 20 y 10. | A, B |
| P03 | contador valida precios de S/ 79 y S/ 62 para 20 y 10 sacos. | El total sigue en S/ 2200. El historial indica dos diferencias de precio. | A, B |
| P04 | digitador envía F8 otra vez con el mismo proveedor después de P01. | HTTP 409 y una sola F8. F-8 es un folio distinto. | C |
| P05 | contador_sur consulta el detalle y envía un POST válido para F8. auditor_sur solicita el CSV de Centro y el propio. | Tres respuestas 403. El CSV de Sur no muestra F8. | A, D |
| P06 | contador valida con un trigger que falla al actualizar azúcar tras la escritura de harina. Se retira y se reenvía la misma petición. | HTTP 500 y reversión sin consumir clave. Después, 303 y una sola confirmación. | A, B, E |
| P07 | contador repite la solicitud de P01 y cambia el motivo conservando la clave. | Recupera F8. El cambio devuelve 409 y siguen dos movimientos. | A, E |
| P08 | contador y contador2 confirman la versión 1 desde sesiones distintas con claves diferentes. auditor compara los reportes. | Un 303 y un 409. Solo una versión 2. Los totales coinciden con P01. | A, B, D |
| Individual | Se registra REC-02 antes de que contador revise 25 sacos de harina y 10 de azúcar. | Se prevé habilitar S/ 2600 y dejar ambos cupos en cero. | A, B, F |

## Consultas de verificación

Aplicar sobre el escenario correspondiente antes de restaurarlo. El ejecutor consulta la base temporal y deja el resultado de cada caso antes de eliminarla.

```sql
-- A. Expediente e historial
SELECT f.folio, f.estado, f.version, m.cuenta, m.accion, m.nota, m.importe/100 AS soles
FROM facturas f JOIN movimientos m ON m.factura=f.id WHERE f.id=1 ORDER BY m.version;
-- B. Cupos
SELECT producto, pedido, aceptado, habilitado, LEAST(pedido,aceptado)-habilitado AS disponible
FROM compras WHERE sede='Centro';
-- C. Folio y proveedor
SELECT proveedor, folio, COUNT(*) FROM facturas WHERE folio='F8' GROUP BY proveedor, folio;
-- D. Resumen del mismo día
SET time_zone='-05:00';
CALL resumen('Centro',CURRENT_DATE(),CURRENT_DATE());
CALL resumen('Sur',CURRENT_DATE(),CURRENT_DATE());
-- E. Movimientos y claves consumidas
SELECT COUNT(*) AS movimientos, COUNT(clave) AS confirmaciones FROM movimientos WHERE factura=1;
-- F. Recepción adicional, solo en la variación
SELECT documento, aceptadas, compra FROM recepciones_extra WHERE documento='REC-02';
```

## Comparación de resultados

La recepción REC-02 cambia el límite porque acredita cinco sacos aceptados adicionales. La orden se mantiene en 30. Antes quedaban 25 − 5 = 20 y después quedan 30 − 5 = 25. La predicción es 25 × 80 + 10 × 60 = S/ 2600. La última fila del informe muestra el resultado obtenido.

Los archivos [P01.csv](evidencias/P01.csv) y [P08.csv](evidencias/P08.csv) conservan las fechas reales. Se omite la marca de tiempo al comparar el contenido. Se usa el mismo día en Lima para las dos salidas.
