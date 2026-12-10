<?php
declare(strict_types=1);
function ecoModerationTransition(string $action,string $reason): ?array {
    $reason=trim($reason);
    if(mb_strlen($reason)>500) return null;
    if($action==='aprobar') return ['from'=>'pendiente','to'=>'validado','reason'=>''];
    if($reason==='') return null;
    if($action==='rechazar') return ['from'=>'pendiente','to'=>'rechazado','reason'=>$reason];
    if($action==='retirar') return ['from'=>'validado','to'=>'pendiente','reason'=>$reason];
    return null;
}
function ecoModerate(PDO $db,int $id,int $administrator,string $action,string $reason): bool {
    $t=ecoModerationTransition($action,$reason);
    if(!$t||$id<1) return false;
    $db->beginTransaction();
    try {
        $stmt=$db->prepare('UPDATE reportes SET estado=? WHERE id=? AND estado=?');
        $stmt->execute([$t['to'],$id,$t['from']]);
        if($stmt->rowCount()!==1) {$db->rollBack();return false;}
        $stmt=$db->prepare('INSERT INTO moderacion_reportes(reporte_id,administrador_id,accion,motivo) VALUES(?,?,?,?)');
        $stmt->execute([$id,$administrator,$action,$t['reason']]);
        $db->commit();
        return true;
    } catch(Throwable $e) {
        if($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
function ecoCsvCell($value): string {
    $text=(string)$value;
    return preg_match('/^[\x00-\x20]*[=+\-@]/u',$text)||preg_match('/^[\t\r\n]/',$text)?"'".$text:$text;
}
