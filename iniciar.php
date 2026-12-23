<?php
if (PHP_SAPI !== 'cli') exit;
chdir(__DIR__);
try {
    if (!is_file('config/local.php')) {
        $ruta=dirname(__DIR__).'/Facturas07/config/local.php';
        $c=require (is_file($ruta)?$ruta:'config/ejemplo.php');
        $c['base']='facturas07_final';
        if (!file_put_contents('config/local.php',"<?php\nreturn ".var_export($c,true).";\n")) throw new Exception('No se pudo guardar la configuración.');
    }
    $c=require 'config/local.php';
    if ($c['base']!=='facturas07_final') throw new Exception('Usa la base facturas07_final en config/local.php.');
    $db=new PDO("mysql:host={$c['host']};port={$c['puerto']};charset=utf8mb4",$c['usuario'],$c['clave']);
    $existe=$db->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='facturas07_final'")->fetchColumn();
    if (!$existe) {
        $sql=file_get_contents('sql/01_instalar.sql');
        $partes=explode('CREATE PROCEDURE',$sql,2);
        $db->exec($partes[0]);
        $db->exec('CREATE PROCEDURE'.$partes[1]);
        echo "Base de la demostración instalada.\n";
    } else {
        $db->query('SELECT id FROM facturas07_final.facturas LIMIT 1');
        echo "Se conserva la base de demostración existente.\n";
    }
    echo "Abre http://localhost/FacturasFinal/public/\n";
    if (!is_dir('evidencias')) mkdir('evidencias');
    $ruta=dirname(__DIR__).'/Facturas07/evidencias';
    if (is_dir($ruta)) {
        foreach(scandir($ruta) as $f) {
            if (preg_match('/\.(png|jpe?g|webp)$/i',$f) && !file_exists("evidencias/$f")) copy("$ruta/$f","evidencias/$f");
        }
    }
    $commit=is_file('version.txt')?trim(file_get_contents('version.txt')):'';
    $p=proc_open([PHP_BINARY,'pruebas/ejecutar.php',$commit],[STDIN,STDOUT,STDERR],$pipes);
    exit(proc_close($p));
} catch(Throwable $e) {
    echo "Revisa MySQL y config/local.php. ".$e->getMessage()."\n";
    exit(1);
}
