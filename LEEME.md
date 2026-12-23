# Control de facturas de proveedores

## Instalación en Laragon

1. Activa Apache y MySQL. Coloca el proyecto en `C:\laragon\www\FacturasFinal`.
2. Si descargaste el proyecto desde Git, ejecuta primero `composer install`. El ZIP ya incluye el cargador.
3. Desde la carpeta del proyecto ejecuta `php iniciar.php`. Si existe la configuración de Facturas07, se reutiliza la conexión. En otro equipo se toma config/ejemplo.php. Si MySQL tiene contraseña, copia el ejemplo a config/local.php y configura los datos antes de iniciar.
4. Abre [La Espiga](http://localhost/FacturasFinal/public/). La base facturas07_final se instala una sola vez. Las pruebas usan otra base temporal y dejan la demostración intacta.

El archivo sql/01_instalar.sql también permite hacer la instalación manual sobre una base nueva. Para comprobar los cambios de la demostración usa `php pruebas/verificar.php`.

## Demostración en el navegador

Entra como contador. Abre F8 y revisa los 20 sacos de harina y 10 de azúcar. Pulsa **Validar factura**. El expediente pasa a la versión 2, muestra S/ 2200 habilitados y ambos saldos quedan en cero. Sal e ingresa como auditor para descargar el CSV.

## Cuentas de práctica

Todas usan Pan2026. Utilízalas solo en el entorno local.

| Sede | Digitador | Contador | Auditoría |
|---|---|---|---|
| Centro | digitador | contador y contador2 | auditor |
| Sur | digitador_sur | contador_sur | auditor_sur |

## Cómo está organizado

- public/index.php recibe las consultas y los formularios. La sede se toma de la cuenta de la sesión.
- src/ServicioFactura.php vuelve a leer la factura y las compras con FOR UPDATE. Si falla una línea, se observa toda la factura.
- src/Repositorio.php abre la conexión PDO y ejecuta consultas parametrizadas.
- vistas/inicio.php muestra los datos. El resumen y el CSV usan el procedimiento resumen.
- pruebas/verificar.php consulta los resultados con MySQLi en modo de solo lectura.

## Reproducir las pruebas

Con PHP 8.2 o superior, PDO MySQL, MySQLi, Composer y MySQL en ejecución, abre la terminal del proyecto. La cuenta local requiere permisos para crear y retirar una base de ensayo, procedimientos y triggers. Se necesitan proc_open y dos puertos locales libres. Las sesiones se ejecutan con el servidor de desarrollo de PHP, solo en la dirección local.

```powershell
php pruebas/ejecutar.php (git rev-parse --short HEAD)
```

Si recibiste el ZIP sin historial Git, ejecuta simplemente `php pruebas/ejecutar.php`. Los resultados se regeneran dentro de evidencias. El programa crea su propia base con un nombre aleatorio, carga el esquema, restaura el escenario inicial entre casos independientes y elimina esa base al finalizar. No ejecutes escenarios.sql ni p06.sql en la base de trabajo.

Para demostrar P05 en el navegador, inicia sesión como contador en Centro, abre F8 y copia la URL. Sal e ingresa como contador_sur. Abre la dirección copiada. Debe verse el aviso 403. La sesión identifica la cuenta y la consulta a cuentas obtiene su sede real. El controlador filtra los expedientes antes de mostrarlos. Al confirmar, el servicio vuelve a comparar sede, rol y autor con las filas bloqueadas.

En P08, ServicioFactura::registrar bloquea la fila de facturas con SELECT ... FOR UPDATE. Repositorio::compras bloquea después las compras de la sede en orden de id. La segunda sesión debe leer la versión actual tras la espera. UNIQUE(clave) impide dos registros con la misma clave y UNIQUE(factura,version) evita dos movimientos de la misma versión. Si se repite la misma solicitud se consulta su huella antes de comprobar la versión.

El ejemplo trabaja con una compra de dos productos por sede. Pedido y recepción se guardan como cantidades acumuladas. La variación registra además una recepción adicional identificada como REC-02 en la base de ensayo. Los nombres comerciales y las cuentas son datos ficticios.
