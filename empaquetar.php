<?php
if (PHP_SAPI !== 'cli') exit;
chdir(__DIR__);
function paso($comando) {
    $p=proc_open(array_merge(['git'],$comando),[STDIN,STDOUT,STDERR],$pipes);
    if (!is_resource($p) || proc_close($p)!==0) exit(1);
}
if (!is_dir('.git')) {
    if (!file_exists('historial.bundle')) exit("Falta historial.bundle. Abre la carpeta original del ZIP.\n");
    paso(['init','-b','main']);
    paso(['fetch','historial.bundle','main']);
    paso(['reset','--mixed','FETCH_HEAD']);
}
paso(['add','--','evidencias/resultados.md','evidencias/P01.csv','evidencias/P08.csv']);
foreach(scandir('evidencias') as $f) {
    if (preg_match('/\.(png|webp|jpe?g)$/i',$f)) paso(['add','--','evidencias/'.$f]);
}
if (trim((string)shell_exec('git diff --cached --name-only'))) paso(['commit','-m','Incorporar resultados locales y evidencias de las pruebas']);
$directorio=__DIR__.'/salida';
if (!is_dir($directorio)) mkdir($directorio);
$zip=$directorio.'/Molina_Mathias_Actividad06_Caso07.zip';
if (file_exists($zip)) exit("Ya existe el archivo en salida. Muévelo antes de crear otro.\n");
paso(['archive','--format=zip','-o',$zip,'HEAD']);
echo "ZIP generado en $zip\n";
