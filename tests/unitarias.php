<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../frontend/pages/shared/geo.php';
require_once __DIR__.'/../frontend/pages/shared/moderation.php';
require_once __DIR__.'/../frontend/pages/shared/security.php';
$pass=0;$fail=0;
function check(bool $ok,string $name):void{
    global $pass,$fail;
    if($ok)$pass++;else $fail++;
    echo ($ok?'OK ':'FALLO ').$name.PHP_EOL;
}
foreach([['Panamá',8.99,-79.52,true],['David',8.43,-82.43,true],['Santiago',8.10,-80.98,true],['Colón',9.35,-79.90,true],['Costa Rica',8.65,-82.96,false],['Acandí',8.511,-77.278,false],['Mar abierto',8,-79,false]] as [$name,$lat,$lng,$want]) check(ecoInsidePanama($lat,$lng)===$want,'Geo: '.$name);
check(!ecoInsidePanama(INF,0),'Coordenadas no finitas');
check(ecoModerationTransition('aprobar','')['to']==='validado','Aprobar');
check(ecoModerationTransition('rechazar','')===null,'Rechazo exige motivo');
check(ecoModerationTransition('rechazar','Duplicado')['to']==='rechazado','Rechazar');
check(ecoModerationTransition('retirar','Verificar')['from']==='validado'&&ecoModerationTransition('retirar','Verificar')['to']==='pendiente','Retirar publicación');
check(ecoModerationTransition('resolver','')===null,'Resolución fuera de alcance');
check(ecoModerationTransition('rechazar',str_repeat('x',501))===null,'Límite del motivo');
foreach(['=1+1','+SUM(1)','-1','@SUM(1)',"\t=1"] as $danger) check(ecoCsvCell($danger)==="'".$danger,'CSV protegido');
check(ecoCsvCell('Reporte de basura')==='Reporte de basura','CSV texto normal');
$owner=['id'=>10,'rol'=>'usuario'];$other=['id'=>11,'rol'=>'usuario'];$admin=['id'=>12,'rol'=>'admin'];
foreach(['pendiente','rechazado','validado'] as $state){
    $report=['estado'=>$state,'usuario_id'=>10];
    check(ecoCanViewPhoto($report,null)===($state==='validado'),'Foto '.$state.' visitante');
    check(ecoCanViewPhoto($report,$other)===($state==='validado'),'Foto '.$state.' otro ciudadano');
    check(ecoCanViewPhoto($report,$owner),'Foto '.$state.' propietario');
    check(ecoCanViewPhoto($report,$admin),'Foto '.$state.' administrador');
}
check(ecoSessionIsValid(['suspendido'=>0,'version_sesion'=>2],2),'Sesión válida');
check(!ecoSessionIsValid(['suspendido'=>1,'version_sesion'=>2],2),'Suspensión invalida sesión');
check(!ecoSessionIsValid(['suspendido'=>0,'version_sesion'=>3],2),'Cambio de versión invalida sesión');
check(!ecoSessionIsValid(null,0),'Cuenta inexistente');
echo "Resultado unitarias: $pass correctas, $fail fallidas.".PHP_EOL;
exit($fail?1:0);
