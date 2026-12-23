# Resultados del ensayo

22/12/2026 20:54:30 (Lima). PHP 8.4.28. Motor 11.8.9-MariaDB-0+deb13u1 from Debian. Commit común a todas las filas — 9be2fbf.

| Caso | Consulta final | Respuesta comprobada |
|---|---|---|
| P01 | Habilitada v2 · S/ 2200 · cupos 0 y 0 · movimientos 2 | F8 habilitada. HTML y CSV coinciden. |
| P04 | Habilitada v2 · S/ 2200 · cupos 0 y 0 · movimientos 2 | HTTP 409. Una sola F8 del mismo proveedor. |
| P07 | Habilitada v2 · S/ 2200 · cupos 0 y 0 · movimientos 2 | Misma clave y contenido recuperan F8. Cambio de contenido devuelve 409. |
| P02 | Observada v2 · S/ 2280 · cupos 20 y 10 · movimientos 2 | Harina: solo quedan 20 sacos. |
| P03 | Observada v2 · S/ 2200 · cupos 20 y 10 · movimientos 2 | Harina: el precio difiere del pactado. Azúcar: el precio difiere del pactado. |
| P05 | En revisión v1 · S/ 0 · cupos 20 y 10 · movimientos 1 | Sur recibió 403 en detalle, POST y CSV ajeno. Su CSV no incluye F8. |
| P06a | En revisión v1 · S/ 0 · cupos 20 y 10 · movimientos 1 | HTTP 500 al escribir azúcar. Sin clave ni cambios parciales. |
| P06b | Habilitada v2 · S/ 2200 · cupos 0 y 0 · movimientos 2 | Misma clave tras retirar el fallo. HTTP 303. |
| P08 | Habilitada v2 · S/ 2200 · cupos 0 y 0 · movimientos 2 | contador HTTP 303, contador2 HTTP 409. Resumen y CSV iguales a P01 salvo hora. |
| Individual | Habilitada v2 · S/ 2600 · cupos 0 y 0 · movimientos 2 | REC-02 sumó cinco aceptados. La orden siguió en 30. |
