<?php
// Dos servidores locales permiten probar dos sesiones en Windows sin depender de Apache.
if (PHP_SAPI !== 'cli') exit;
chdir(dirname(__DIR__));
date_default_timezone_set('America/Lima');
require 'vendor/autoload.php';
use Panaderia\Repositorio;

function comprobar($ok,$mensaje) {
    if (!$ok) throw new RuntimeException($mensaje);
}
function consulta($sql) {
    global $db;
    return $db->query($sql)->fetchColumn();
}
function preparar($extra='') {
    global $db;
    $db->exec(file_get_contents('sql/escenarios.sql'));
    if ($extra) $db->exec(file_get_contents("sql/$extra.sql"));
}
function enviar($sesion,$url='',$datos=[]) {
    [$puerto,$cookie]=$sesion;
    $s=fsockopen('127.0.0.1',$puerto,$errno,$error,5);
    stream_set_timeout($s,15);
    $metodo=$datos?'POST':'GET';
    $body=http_build_query($datos);
    $cab="$metodo /index.php$url HTTP/1.1\r\nHost: 127.0.0.1:$puerto\r\nConnection: close\r\n";
    if ($cookie) $cab.="Cookie: $cookie\r\n";
    if ($datos) $cab.="Content-Type: application/x-www-form-urlencoded\r\nContent-Length: ".strlen($body)."\r\n";
    fwrite($s,$cab."\r\n".$body);
    return $s;
}
function leer($s,$esperado=200) {
    $raw=stream_get_contents($s);
    fclose($s);
    [$cab,$html]=array_pad(explode("\r\n\r\n",$raw,2),2,'');
    $codigo=(int)substr($cab,9,3);
    comprobar(!$esperado || $esperado==$codigo,"Se esperaba HTTP $esperado. Llegó $codigo. ".substr(trim(strip_tags($html)),0,160));
    preg_match('/Set-Cookie: ([^;]+)/i',$cab,$m);
    return [$html,$m[1]??'',$codigo,$cab];
}
function token($html) {
    comprobar(preg_match('/name="csrf" value="([a-f0-9]+)"/',$html,$m),'No se encontró el formulario.');
    return $m[1];
}
function entrar($puerto,$usuario) {
    [$html,$cookie]=leer(enviar([$puerto,'']));
    [, $cookie]=leer(enviar([$puerto,$cookie],'',['csrf'=>token($html),'accion'=>'entrar','usuario'=>$usuario,'password'=>'Pan2026']),303);
    $csrf=token(leer(enviar([$puerto,$cookie]))[0]);
    return [$puerto,$cookie,$csrf];
}
function datos($s) {
    return ['csrf'=>$s[2],'accion'=>'validar','clave'=>bin2hex(random_bytes(16)),'id'=>'1','version'=>'1','motivo'=>''];
}
function estado() {
    return consulta("SELECT CONCAT(f.estado,' v',f.version,' | S/ ',m.importe DIV 100,' | cupos ',a.aceptado-a.habilitado,' y ',b.aceptado-b.habilitado,' | movimientos ',(SELECT COUNT(*) FROM movimientos)) FROM facturas f JOIN movimientos m ON m.factura=f.id AND m.version=f.version JOIN compras a ON a.id=1 JOIN compras b ON b.id=2 WHERE f.id=1");
}
function registrar($caso,$esperado,$extra='') {
    global $lineas;
    $real=estado();
    comprobar($real===$esperado,"$caso obtuvo $real");
    $lineas[]="| $caso | ".str_replace('|','·',$real)." | $extra |";
    echo "[OK] $caso  $real\n    $extra\n";
}
function reporte($s,$caso) {
    $f=date('Y-m-d');
    $url="?desde=$f&hasta=$f";
    $html=leer(enviar($s,$url))[0];
    $csv=leer(enviar($s,$url.'&csv=1'))[0];
    comprobar(str_contains($html,'Habilitada · S/ 2,200.00') && str_contains($html,'Observada · S/ 0.00') &&
        str_contains($csv,'Habilitada;2200.00') && str_contains($csv,'"Total Habilitada";2200.00') &&
        str_contains($csv,'"Total Observada";0.00'),"Revisar resumen y CSV de $caso");
    file_put_contents("evidencias/$caso.csv",$csv);
    return preg_replace('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/','fecha',$csv);
}
function servidor($dir) {
    global $procesos;
    $socket=stream_socket_server('tcp://127.0.0.1:0');
    $puerto=(int)explode(':',stream_socket_get_name($socket,false))[1];
    fclose($socket);
    $log="$dir/servidor.log";
    $p=proc_open([PHP_BINARY,'-d','session.save_path='.$dir,'-d','session.name=PRUEBA07','-d','display_errors=0','-S',"127.0.0.1:$puerto",'-t',$dir.'/public'],
        [0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes);
    comprobar(is_resource($p),'No se pudo iniciar PHP local.');
    $procesos[]=$p;
    fclose($pipes[0]);
    for($i=0;$i<50;$i++) {
        usleep(100000);
        if ($s=@fsockopen('127.0.0.1',$puerto,$n,$msg,1)) { fclose($s); return $puerto; }
    }
    throw new RuntimeException('No respondió el servidor local.');
}
function limpiar($dir) {
    foreach (scandir($dir) as $f) {
        if ($f==='.' || $f==='..') continue;
        $p="$dir/$f";
        if (is_dir($p)) limpiar($p); else unlink($p);
    }
    rmdir($dir);
}
$nombre='ensayo07_'.bin2hex(random_bytes(5));
$dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.$nombre;
$procesos=[]; $creada=false; $temporal=false; $salida=0;
try {
    $c=require 'config/local.php';
    $admin=new PDO("mysql:host={$c['host']};port={$c['puerto']};charset=utf8mb4",$c['usuario'],$c['clave']);
    $admin->exec("CREATE DATABASE $nombre CHARACTER SET utf8mb4");
    $creada=true;
    $c['base']=$nombre;
    $db=(new Repositorio($c))->db;
    $sql=file_get_contents('sql/01_instalar.sql');
    $db->exec(substr($sql,strpos($sql,'SET NAMES'),strpos($sql,'CREATE PROCEDURE')-strpos($sql,'SET NAMES')));
    $db->exec(substr($sql,strpos($sql,'CREATE PROCEDURE')));
    comprobar(mkdir($dir,0700),'No se pudo crear el directorio temporal.');
    $temporal=true;
    mkdir("$dir/public"); mkdir("$dir/config");
    file_put_contents("$dir/config/local.php","<?php return ".var_export($c,true).";");
    $index=file_get_contents('public/index.php');
    foreach (['vendor/autoload.php','vistas/inicio.php'] as $archivo) {
        $index=str_replace("__DIR__.'/../$archivo'",var_export(realpath($archivo),true),$index);
    }
    file_put_contents("$dir/public/index.php",$index);
    $a=servidor($dir); $b=servidor($dir);
    echo "Base aislada $nombre | PHP ".PHP_VERSION." | SQL ".consulta("SELECT VERSION()")."\n";
    $uno=entrar($a,'contador'); $dos=entrar($b,'contador2');
    $aud=entrar($a,'auditor'); $sur=entrar($a,'contador_sur');
    $asur=entrar($a,'auditor_sur'); $dig=entrar($a,'digitador');
    $ok='Habilitada v2 | S/ 2200 | cupos 0 y 0 | movimientos 2';
    $inicio='En revisión v1 | S/ 0 | cupos 20 y 10 | movimientos 1';
    $lineas=[];
    preparar();
    $p=datos($uno);
    $original=leer(enviar($uno,'',$p),303);
    $base=reporte($aud,'P01');
    registrar('P01',$ok,'F8 habilitada. HTML y CSV coinciden.');
    $otra=['csrf'=>$dig[2],'accion'=>'enviar','folio'=>'F8','id'=>'0','version'=>'0','clave'=>bin2hex(random_bytes(16)),
        'cantidad'=>[1=>20,2=>10],'precio'=>[1=>80,2=>60]];
    leer(enviar($dig,'',$otra),409);
    comprobar(consulta("SELECT COUNT(*) FROM facturas WHERE folio='F8'")==1,'Folio duplicado');
    registrar('P04',$ok,'HTTP 409. Una sola F8 del mismo proveedor.');
    $retry=leer(enviar($uno,'',$p),303);
    foreach ([$original,$retry] as $resp) comprobar(str_contains($resp[3],'Location: index.php?id=1'),'Resultado distinto');
    $p['motivo']='Solicitud modificada';
    leer(enviar($uno,'',$p),409);
    registrar('P07',$ok,'Misma clave y contenido recuperan F8. Cambio de contenido devuelve 409.');
    preparar('p02');
    leer(enviar($uno,'',datos($uno)),303);
    $nota=consulta('SELECT nota FROM movimientos WHERE version=2');
    comprobar(str_contains($nota,'20 sacos'),'Falta el límite');
    registrar('P02','Observada v2 | S/ 2280 | cupos 20 y 10 | movimientos 2',$nota);
    preparar('p03');
    leer(enviar($uno,'',datos($uno)),303);
    $nota=consulta('SELECT nota FROM movimientos WHERE version=2');
    comprobar(substr_count($nota,'precio difiere')===2,'Faltan diferencias');
    registrar('P03','Observada v2 | S/ 2200 | cupos 20 y 10 | movimientos 2',$nota);
    preparar();
    leer(enviar($sur,'?id=1'),403);
    $denegada=leer(enviar($sur,'',datos($sur)),403);
    comprobar(str_contains($denegada[0],'No tienes permiso'),'Revisar permiso POST');
    leer(enviar($asur,'?csv=1&sede=Centro'),403);
    comprobar(!str_contains(leer(enviar($asur,'?csv=1'))[0],'F8'),'Datos ajenos en CSV');
    registrar('P05',$inicio,'Sur recibió 403 en detalle, POST y CSV ajeno. Su CSV no incluye F8.');
    preparar();
    $db->exec(file_get_contents('sql/p06.sql'));
    $p=datos($uno);
    leer(enviar($uno,'',$p),500);
    comprobar(consulta('SELECT COUNT(clave) FROM movimientos')==0,'Se consumió la clave');
    registrar('P06a',$inicio,'HTTP 500 al escribir azúcar. Sin clave ni cambios parciales.');
    $db->exec('DROP TRIGGER fallo_azucar');
    leer(enviar($uno,'',$p),303);
    registrar('P06b',$ok,'Misma clave tras retirar el fallo. HTTP 303.');
    preparar();
    $db->beginTransaction();
    $db->query('SELECT id FROM facturas WHERE id=1 FOR UPDATE')->fetchAll();
    $s1=enviar($uno,'',datos($uno)); $s2=enviar($dos,'',datos($dos));
    usleep(500000);
    $db->commit();
    $codigos=[leer($s1,0)[2],leer($s2,0)[2]];
    $orden=$codigos; sort($orden);
    comprobar($orden===[303,409],'Revisar concurrencia '.implode(',',$codigos));
    comprobar(reporte($aud,'P08')===$base,'Los CSV difieren');
    registrar('P08',$ok,"contador HTTP $codigos[0], contador2 HTTP $codigos[1]. Resumen y CSV iguales a P01 salvo hora.");
    echo "Predicción antes de REC-02: 30 aceptados menos 5 habilitados permiten 25. Total S/ 2600.\n";
    preparar('individual');
    comprobar(consulta('SELECT aceptado-habilitado FROM compras WHERE id=1')==25,'Revisar recepción');
    leer(enviar($uno,'',datos($uno)),303);
    registrar('Individual','Habilitada v2 | S/ 2600 | cupos 0 y 0 | movimientos 2','REC-02 sumó cinco aceptados. La orden siguió en 30.');
    $commit=trim($argv[1]??'');
    if (!preg_match('/^[0-9a-f]{7,40}$/D',$commit)) $commit='pendiente de asociar';
    $texto="# Resultados del ensayo\n\n".date('d/m/Y H:i:s')." (Lima). PHP ".PHP_VERSION.". Motor ".consulta('SELECT VERSION()').". Commit común a todas las filas — $commit.\n\n| Caso | Consulta final | Respuesta comprobada |\n|---|---|---|\n".implode("\n",$lineas)."\n";
    comprobar(file_put_contents('evidencias/resultados.md',$texto)!==false,'No se pudo guardar el informe.');
    echo "PRUEBAS COMPLETAS. Consulta evidencias/resultados.md\n";
} catch (Throwable $e) {
    echo "DETENIDO: ".$e->getMessage()." (línea ".$e->getLine().")\n";
    $salida=1;
} finally {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    foreach ($procesos as $p) { proc_terminate($p); proc_close($p); }
    if ($temporal) limpiar($dir);
    if ($creada) $admin->exec("DROP DATABASE $nombre");
}
exit($salida);
