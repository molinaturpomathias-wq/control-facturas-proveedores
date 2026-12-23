# La Espiga · Control de facturas de proveedores

Mathias Miguel Molina Turpo  
IESTP Benjamín Franklin · Taller de Programación Web · Actividad 06 · Caso 07

Para empezar en Laragon, abre la carpeta FacturasFinal en la terminal y ejecuta `php iniciar.php`.

## ¿Por qué se aceptan solo 20 sacos?

De los 30 sacos de harina pedidos, la panadería aceptó 25 y ya había habilitado 5. Por eso la factura F8 puede incluir 20 sacos de harina y 10 de azúcar. El total correcto es S/ 2 200. Si se facturan 21 sacos de harina, se observa la factura completa y ambos cupos se conservan.

El digitador envía la solicitud y puede corregirla después de una devolución. El contador revisa la compra y el historial. Auditoría consulta el resumen de su sede y descarga los mismos resultados en CSV. El sistema trabaja con PHP, PDO y MySQL. Los precios se guardan en céntimos.

- [Instalación, cuentas y prueba desde el navegador](LEEME.md)
- [Procedimiento y resultados de las pruebas](evidencias.md)
- [Casos de uso](diagramas/casos.svg) · [Secuencia](diagramas/secuencia.svg) · [Clases](diagramas/clases.svg)

## Uso de IA

Me apoyé en ChatGPT para el código, las pruebas, los diagramas y la documentación. Me sugirió revisar la clave del envío antes que la versión. En P07 repetí la solicitud y recuperé F8. Al cambiar el motivo obtuve el error 409 y seguían los mismos dos movimientos. También ajusté la importación a UTF-8 para que MySQL reconociera «En revisión».
