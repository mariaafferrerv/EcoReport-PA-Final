<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!extension_loaded('curl')){fwrite(STDERR,"Habilita la extensión curl de PHP.\n");exit(1);}
$base=rtrim($argv[1]??'http://localhost/EcoReport/frontend/pages','/');
$url=parse_url($base);
if(!is_array($url)||($url['scheme']??'')!=='http'||!in_array($url['host']??'',['localhost','127.0.0.1'],true)||isset($url['user'])||isset($url['pass'])||isset($url['query'])||isset($url['fragment'])){fwrite(STDERR,"Usa exclusivamente la instalación local de pruebas.\n");exit(1);}
require_once __DIR__.'/../config/connection.php';
require_once __DIR__.'/../frontend/pages/shared/security.php';
$conexion->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$token=bin2hex(random_bytes(7));
$password=bin2hex(random_bytes(12));
$newPassword=bin2hex(random_bytes(12));
$emails=[];$ids=[];$reports=[];$jars=[];$photoFile=null;$pass=0;$fail=0;
function itCheck(bool $ok,string $name):void{global $pass,$fail;if($ok)$pass++;else $fail++;echo ($ok?'OK ':'FALLO ').$name.PHP_EOL;}
function jar():string{global $jars;$path=tempnam(sys_get_temp_dir(),'eco');if(!$path)throw new RuntimeException('No se pudo crear cookie temporal.');$jars[]=$path;return $path;}
function request(string $url,string $cookie,?array $post=null):array{
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_TIMEOUT=>15,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP]);
    if($post!==null){curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($post));}
    $body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    if($body===false)throw new RuntimeException('HTTP local: '.curl_error($ch));
    curl_setopt($ch,CURLOPT_COOKIELIST,'FLUSH');curl_close($ch);unset($ch);
    return [$status,$body];
}
function csrf(string $html):string{
    if(!preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/',$html,$match))throw new RuntimeException('No se encontró token CSRF. Comprueba que Apache y la migración estén activos.');
    return $match[1];
}
function signIn(string $base,string $cookie,string $email,string $password):bool{
    [$status,$html]=request($base.'/login/login.php',$cookie);
    if($status!==200)return false;
    [$status]=request($base.'/login/login.php',$cookie,['action'=>'login','correo'=>$email,'password'=>$password,'csrf_token'=>csrf($html)]);
    return in_array($status,[302,303],true);
}
function reportState(PDO $db,int $id):string{
    $s=$db->prepare('SELECT estado FROM reportes WHERE id=?');$s->execute([$id]);return (string)$s->fetchColumn();
}
function apiContains(string $base,string $cookie,int $id):bool{
    [$status,$body]=request($base.'/reports/api.php',$cookie);
    if($status!==200)throw new RuntimeException('API HTTP '.$status);
    $rows=json_decode($body,true,512,JSON_THROW_ON_ERROR);
    foreach($rows as $row)if((int)($row['id']??0)===$id)return true;
    return false;
}
try{
    // Solo se crean datos sintéticos de esta ejecución. Se limpian al finalizar.
    foreach(['usuario','usuario','admin'] as $i=>$role){
        $email='prueba-'.$token.'-'.$i.'@ecoreport.test';
        $s=$conexion->prepare('INSERT INTO usuarios(nombre,correo,password_hash,rol) VALUES(?,?,?,?)');
        $s->execute(['Prueba automática '.$token.' '.$i,$email,password_hash($password,PASSWORD_DEFAULT),$role]);
        $ids[]=(int)$conexion->lastInsertId();$emails[]=$email;
    }
    $name='test-'.$token.'.png';
    $photoFile=__DIR__.'/../frontend/storage/reportes/'.$name;
    $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2ZkAAAAASUVORK5CYII=',true);
    if($png===false||file_put_contents($photoFile,$png)===false)throw new RuntimeException('No se pudo escribir evidencia temporal.');
    $s=$conexion->prepare("INSERT INTO reportes(usuario_id,categoria,descripcion,foto,lat,lng,estado) VALUES(?,'basura',?,?,8.99,-79.52,'pendiente')");
    $s->execute([$ids[0],'Evidencia sintética '.$token,'storage/reportes/'.$name]);$rid=(int)$conexion->lastInsertId();$reports[]=$rid;
    $guest=jar();$a=jar();$other=jar();$admin=jar();
    itCheck(signIn($base,$a,$emails[0],$password),'Inicio ciudadano A');
    itCheck(signIn($base,$other,$emails[1],$password),'Inicio ciudadano B');
    itCheck(signIn($base,$admin,$emails[2],$password),'Inicio administrador');
    $photo=$base.'/reports/foto.php?id='.$rid;
    itCheck(request($photo,$guest)[0]===404,'Pendiente no accesible por visitante');
    itCheck(request($photo,$other)[0]===404,'Pendiente no accesible por otro ciudadano');
    itCheck(request($photo,$a)[0]===200,'Pendiente visible al propietario');
    itCheck(request($photo,$admin)[0]===200,'Pendiente visible al administrador');
    itCheck(request(dirname($base).'/storage/reportes/'.$name,$guest)[0]===403,'Apache bloquea acceso directo a la foto');
    itCheck(!apiContains($base,$guest,$rid),'Pendiente ausente de API pública');
    itCheck(request($base.'/admin/index.php',$a)[0]===403,'Ciudadano no accede a administración');
    itCheck(request($base.'/admin/usuarios.php',$a)[0]===403,'Ciudadano no accede al directorio');
    itCheck(str_contains(request($base.'/usuario/reportes.php',$a)[1],'Evidencia sintética '.$token),'Mis reportes muestra el propio');
    itCheck(!str_contains(request($base.'/usuario/reportes.php',$other)[1],'Evidencia sintética '.$token),'Mis reportes no muestra el ajeno');
    $panel=$base.'/admin/index.php?estado=todos&q='.rawurlencode($token);
    $adminCsrf=csrf(request($panel,$admin)[1]);
    $moderate=static function(string $action,string $reason='',?string $override=null)use($panel,$admin,$adminCsrf,$rid){
        return request($panel,$admin,['accion'=>$action,'motivo'=>$reason,'reporte_id'=>$rid,'csrf_token'=>$override??$adminCsrf])[0];
    };
    $moderate('aprobar','','incorrecto');
    itCheck(reportState($conexion,$rid)==='pendiente','CSRF inválido no aprueba');
    $moderate('rechazar');
    itCheck(reportState($conexion,$rid)==='pendiente','Rechazo sin motivo no modifica');
    $moderate('aprobar');
    itCheck(reportState($conexion,$rid)==='validado','Aprobación registrada');
    itCheck(apiContains($base,$guest,$rid),'Aprobado visible en API');
    itCheck(request($photo,$guest)[0]===200,'Aprobado permite ver foto');
    $moderate('retirar','Prueba de retiro '.$token);
    itCheck(reportState($conexion,$rid)==='pendiente','Retiro vuelve a pendiente');
    itCheck(!apiContains($base,$guest,$rid),'Retirado desaparece de API');
    itCheck(request($photo,$guest)[0]===404,'Retirado oculta foto');
    $moderate('rechazar','Prueba de rechazo '.$token);
    itCheck(reportState($conexion,$rid)==='rechazado','Rechazo registrado');
    itCheck(str_contains(request($base.'/usuario/reportes.php',$a)[1],'Prueba de rechazo '.$token),'Ciudadano consulta motivo');
    itCheck(request($photo,$other)[0]===404,'Rechazado mantiene privacidad');
    $csv=request($panel.'&exportar=csv',$admin);
    itCheck($csv[0]===200&&str_contains($csv[1],$token)&&!str_contains($csv[1],$emails[0]),'CSV filtrado sin correo');
    ecoChangeCitizenSecurity($conexion,$ids[0],'suspender','Prueba '.$token);
    itCheck(request($base.'/usuario/perfil.php',$a)[0]===302,'Suspensión invalida sesión existente');
    itCheck(request($photo,$a)[0]===404,'Suspensión impide acceso a foto privada');
    ecoChangeCitizenSecurity($conexion,$ids[0],'reactivar','');
    $code=ecoChangeCitizenSecurity($conexion,$ids[0],'recuperar','');
    itCheck(is_string($code)&&!ecoRecoverPassword($conexion,$emails[0],str_repeat('0',32),$newPassword),'Código incorrecto rechazado');
    itCheck(ecoRecoverPassword($conexion,$emails[0],$code,$newPassword),'Código válido cambia contraseña');
    itCheck(!ecoRecoverPassword($conexion,$emails[0],$code,$password),'Código no reutilizable');
    itCheck(signIn($base,jar(),$emails[0],$newPassword),'Nueva contraseña permite acceder');
}catch(Throwable $e){$fail++;fwrite(STDERR,'Prueba interrumpida: '.$e->getMessage().PHP_EOL);}
finally{
    try{
        foreach($reports as $rid){$s=$conexion->prepare('DELETE FROM reportes WHERE id=?');$s->execute([$rid]);}
        foreach($ids as $uid){$s=$conexion->prepare('DELETE FROM usuarios WHERE id=?');$s->execute([$uid]);}
        if($photoFile!==null&&is_file($photoFile))unlink($photoFile);
    }catch(Throwable $e){$fail++;fwrite(STDERR,'No se completó limpieza de datos de prueba: '.$token.PHP_EOL);}
    foreach($jars as $path)if(is_file($path))unlink($path);
}
echo "Integración: $pass correctas, $fail fallidas. Solo se usaron registros sintéticos de prueba.".PHP_EOL;
exit($fail?1:0);
