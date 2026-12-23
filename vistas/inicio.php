<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>La Espiga · Facturas</title><link rel="stylesheet" href="estilos.css"></head>
<body><main>
<header><a class="marca" href="index.php"><span>✳</span> La Espiga</a>
<?php if ($u): ?><form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>">
<?=h($u['usuario'])?> · <?=h($u['sede'])?> <button class="claro" name="accion" value="salir">Salir</button></form><?php endif ?></header>
<?php if(isset($error)): ?>
<section><small>AVISO <?=http_response_code()?></small><h2><?=h($error)?></h2><a href="index.php">Volver al inicio</a></section>
<?php elseif (!$u): ?>
<section class="login"><small>CUENTAS POR PAGAR</small><h1>Control de facturas</h1>
<p>Ingresa con la cuenta de tu sede.</p><form method="post">
<input type="hidden" name="csrf" value="<?=$csrf?>">
<label>Usuario<input name="usuario" required autofocus></label>
<label>Contraseña<input type="password" name="password" required></label>
<button name="accion" value="entrar">Ingresar →</button></form></section>
<?php else: ?>
<small><?=h($u['rol'])?> / SEDE <?=h($sede)?></small>
<h1><?=$f?'Factura '.h($f['folio']):'Facturas de proveedores'?></h1>
<?php if (!$f): ?>
<section><h2>Expedientes</h2>
<?php if (!$facturas): ?><p>Todavía no hay facturas en esta sede.</p><?php endif ?>
<?php foreach ($facturas as $fila): ?>
<a class="linea" href="?id=<?=$fila['id']?>"><strong><?=h($fila['folio'])?></strong> <?=h($fila['proveedor'])?> <b><?=h($fila['estado'])?></b> →</a>
<?php endforeach ?></section>
<?php else: ?>
<a href="index.php">← Todas las facturas</a>
<section><b><?=h($f['estado'])?></b> Versión <?=$f['version']?>
<h2>Importe facturado · <?=soles(array_sum(array_map(fn($l)=>$l['cantidad']*$l['precio'],$actual)))?></h2>
<table><tr><th>Versión enviada</th><th>Producto</th><th>Sacos</th><th>Precio cobrado</th><th>Subtotal</th></tr>
<?php foreach ($detalle as $l): ?><tr><td><?=$l['version']?></td><td><?=h($l['producto'])?></td><td><?=$l['cantidad']?></td><td><?=soles($l['precio'])?></td><td><?=soles($l['cantidad']*$l['precio'])?></td></tr><?php endforeach ?></table></section>
<?php endif ?>
<section><small>COMPRA Y RECEPCIÓN</small><h2><?=h($compras[0]['proveedor'])?></h2>
<table><tr><th>Producto</th><th>Pedido</th><th>Aceptado</th><th>Habilitado</th><th>Disponible hoy</th><th>Precio pactado</th></tr>
<?php foreach ($compras as $c): ?><tr><td><?=h($c['producto'])?></td><?php foreach(['pedido','aceptado','habilitado','disponible'] as $k): ?><td><?=$c[$k]?></td><?php endforeach ?><td><?=soles($c['precio'])?></td></tr><?php endforeach ?></table></section>
<?php if ($f): ?><section><h2>Historial</h2><?php foreach($historia as $m): ?>
<p><strong><?=h($m['accion'])?></strong> · <?=h($m['usuario'])?> · <?=h($m['fecha'])?><br><?=h($m['nota'])?></p><?php endforeach ?></section><?php endif ?>
<form method="post">
<input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="clave" value="<?=$clave?>">
<input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="version" value="<?=$f['version']??0?>">
<?php if ($u['rol']==='Contador' && $f && $f['estado']==='En revisión'): ?>
<section><h2>Revisar factura</h2><p>Si hay alguna diferencia, se observará toda la factura.</p>
<button name="accion" value="validar">Validar factura</button>
<label>Motivo de devolución<input name="motivo" placeholder="Indica qué debe corregirse"></label>
<button class="claro" name="accion" value="devolver">Devolver para corregir</button></section>
<?php elseif ($u['rol']==='Digitador' && (!$f || ($f['estado']==='Devuelta' && $f['autor']==$u['id']))): ?>
<section><h2><?=$f?'Corregir factura':'Nueva factura'?></h2>
<?php if (!$f): ?><label>Folio<input name="folio" maxlength="24" required></label><?php endif ?>
<?php foreach($compras as $c): $n=$c['id']; ?>
<div class="linea"><?=h($c['producto'])?>
<label>Sacos<input type="number" min="1" name="cantidad[<?=$n?>]" value="<?=$actual[$n]['cantidad']??''?>" required></label>
<label>Precio unitario (S/)<input type="number" min="0.01" step="0.01" name="precio[<?=$n?>]" value="<?=($actual[$n]['precio']??$c['precio'])/100?>" required></label></div>
<?php endforeach ?><button name="accion" value="enviar">Enviar a revisión</button></section>
<?php endif ?></form>
<?php if(isset($resumen)): ?><section><h2>Resumen de la sede</h2>
<form class="linea"><label>Desde<input type="date" name="desde" value="<?=h($desde)?>"></label><label>Hasta<input type="date" name="hasta" value="<?=h($hasta)?>"></label><button>Filtrar</button><button name="csv" value="1" class="claro">Descargar CSV</button></form>
<?php foreach($resumen as $m): ?><p><?=h($m['folio'].' · '.$m['fecha'].' · '.$m['accion'])?> · <?=soles($m['importe'])?></p><?php endforeach ?>
<?php foreach($totales as $estado=>$n): ?><p><strong><?=$estado?> · <?=soles($n)?></strong></p><?php endforeach ?></section><?php endif ?>
<?php endif ?></main></body></html>
