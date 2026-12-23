<?php
if (PHP_SAPI !== 'cli') exit;
$c = require __DIR__.'/../config/local.php';
$db = new mysqli($c['host'],$c['usuario'],$c['clave'],$c['base'],$c['puerto']);
$db->set_charset('utf8mb4');
$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
foreach (['SELECT folio,estado,version FROM facturas',
          'SELECT sede,producto,LEAST(pedido,aceptado)-habilitado AS disponible FROM compras',
          'SELECT factura,accion,importe/100 AS soles FROM movimientos'] as $sql) {
    foreach ($db->query($sql) as $fila) echo implode(' | ',$fila), PHP_EOL;
}
$db->commit();
