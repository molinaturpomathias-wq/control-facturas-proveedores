<?php
use Panaderia\{Repositorio,ServicioFactura};

session_start();
date_default_timezone_set('America/Lima');
require __DIR__.'/../vendor/autoload.php';
function h($valor){ return htmlspecialchars((string)$valor,ENT_QUOTES,'UTF-8'); }
function soles($n){ return 'S/ '.number_format($n/100,2); }
function ir($ruta='index.php'){ header("Location: ".$ruta,true,303); exit; }
$csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(20));
$clave = bin2hex(random_bytes(16));
$u = null;
try {
    $config = __DIR__.'/../config/local.php';
    $r = new Repositorio(require(is_file($config)?$config:__DIR__.'/../config/ejemplo.php'));
    $u = $r->consulta('SELECT id,usuario,rol,sede FROM cuentas WHERE id=?',[$_SESSION['id']??0])[0] ?? null;
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!hash_equals($csrf,$_POST['csrf']??'')) throw new DomainException('Actualiza la página y vuelve a intentarlo.',403);
        if ($_POST['accion']==='salir') { session_destroy(); ir(); }
        if (!$u) {
            $fila = $r->consulta('SELECT * FROM cuentas WHERE usuario=?',[trim($_POST['usuario']??'')])[0]??null;
            if (!$fila || !password_verify($_POST['password']??'',$fila['clave'])) throw new DomainException('Revisa tu usuario y contraseña.',403);
            session_regenerate_id(true);
            $_SESSION = ['id'=>$fila['id']];
            ir();
        }
        $id = (new ServicioFactura($r))->procesar($u['id'],$_POST);
        ir('index.php?id='.$id);
    }
    if ($u) {
        $sede = $u['sede'];
        $id = (int)($_GET['id']??0);
        $compras = $r->compras($sede);
        $facturas = $r->consulta('SELECT * FROM facturas WHERE sede=? ORDER BY id DESC',[$sede]);
        $f = array_column($facturas,null,'id')[$id] ?? null;
        if (($id && !$f) || ($_GET['sede']??$sede)!==$sede) throw new DomainException('No tienes acceso a esa sede o factura.',403);
        if ($f) {
            $detalle = $r->consulta('SELECT d.*,c.producto,c.precio AS pactado FROM detalle d JOIN compras c ON c.id=d.compra
                                     WHERE factura=? ORDER BY version DESC,compra',[$id]);
            $historia = $r->consulta('SELECT m.*,c.usuario FROM movimientos m JOIN cuentas c ON c.id=m.cuenta WHERE factura=? ORDER BY version DESC',[$id]);
            $actual = array_column(array_filter($detalle,fn($l)=>$l['version']==$detalle[0]['version']),null,'compra');
        }
        if (isset($_GET['csv']) || $u['rol']==='Auditoría') {
            if ($u['rol']!=='Auditoría') throw new DomainException('Solo Auditoría puede exportar el resumen.',403);
            $desde = $_GET['desde']??date('Y-m-01');
            $hasta = $_GET['hasta']??date('Y-m-d');
            foreach ([$desde,$hasta] as $fecha) {
                if (date('Y-m-d',strtotime($fecha) ?: 0)!==$fecha || $desde>$hasta)
                    throw new DomainException('Revisa el intervalo de fechas.',422);
            }
            $resumen = $r->consulta('CALL resumen(?,?,?)',[$sede,$desde,$hasta]);
            $totales = ['Habilitada'=>0,'Observada'=>0];
            foreach ($resumen as $m) $totales[$m['accion']] += $m['importe'];
            if (isset($_GET['csv'])) {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="resumen.csv"');
                $salida = fopen('php://output','w');
                echo "\xEF\xBB\xBF";
                $filaCsv = fn($a)=>fputcsv($salida,$a,';','"','');
                $filaCsv(['Folio','Fecha','Estado','Importe (S/)']);
                foreach ($resumen as $m) $filaCsv([$m['folio'],$m['fecha'],$m['accion'],number_format($m['importe']/100,2,'.','')]);
                foreach ($totales as $estado=>$n) $filaCsv(['','', 'Total '.$estado,number_format($n/100,2,'.','')]);
                exit;
            }
        }
    }
} catch (DomainException $e) {
    http_response_code($e->getCode());
    $error = $e->getMessage();
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    $error = 'No se pudo completar la operación. Revisa la conexión, las tablas y el registro de PHP.';
}
require __DIR__.'/../vistas/inicio.php';
