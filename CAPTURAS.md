# Dónde tomar las capturas

La guía pide documentar cada caso. La numeración de las imágenes sirve para organizar la carpeta evidencias. Conserva las que ya tengas y evita repetirlas.

| Imagen | Qué debe verse |
|---|---|
| 1 y 2 | F8 habilitada por S/ 2200 y la consulta de cupos en cero. |
| 3 y 4 | Rechazo al volver a enviar F8 del mismo proveedor y recuento de un solo folio. F-8 no sirve para esta prueba. |
| 5 | P07, recuperación de F8, error 409 al modificar el contenido y dos movimientos. |
| 6 y 7 | Resumen de Centro y CSV con los mismos filtros e importes. |
| 8 y 9 | P02, factura observada por cobrar 21 sacos y saldos de 20 y 10. |
| 10 y 11 | P03, dos diferencias de precio por un total de S/ 2200 y saldos intactos. |
| 12 y 13 | Denegación del expediente de Centro y de su CSV desde Sur. |
| 14 | En la terminal, amplía la ventana y muestra P04, P05, P06a y P06b. Se ven el duplicado, los permisos, el fallo y el reintento. |
| 15 | En la misma terminal muestra P08, la predicción, el resultado individual y el mensaje de pruebas completas. |

Si faltan imágenes, el informe evidencias/resultados.md contiene el resultado de las pruebas automáticas. Se puede abrir con Ctrl + Mayús + V en Visual Studio Code. Guarda las capturas antes de comprimir la entrega. Los tres diagramas ya están en diagramas y no requieren captura.

## Preparar la entrega

Con el ZIP original, guarda las capturas en evidencias y ejecuta `php empaquetar.php`. Se recuperan los commits incluidos y se agregan las evidencias locales. El archivo de salida no incluye las credenciales ni vendor. El enlace al repositorio se entrega por separado.
