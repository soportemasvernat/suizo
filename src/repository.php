<?php
function getAgent($id) {
    return query('SELECT IDRELOJ,NRODOC,APELLIDOYNOMBRE FROM legajos WHERE IDRELOJ = ?', array($id))->fetch();
}
function getPermit($id) {
    return query('SELECT p.*,l.APELLIDOYNOMBRE,l.NRODOC,u.NOMBRE AS creador FROM suizo_permisos p JOIN legajos l ON l.IDRELOJ=p.agente_id JOIN usuarios u ON u.CODUSUARIO=p.creado_por WHERE p.id=?',array($id))->fetch();
}
function getAgentSchedule($id) {
    return query('SELECT h.DESCRIPCION,h.HORASEMA FROM legajos l LEFT JOIN horariospersonal h ON h.CODIGO=l.horario WHERE l.IDRELOJ=?',array($id))->fetch();
}
function monthKey($agent, $date) { return array((int)$agent,(int)substr($date,0,4),(int)substr($date,5,2)); }
function lockMonths($keys) {
    $unique=array();
    foreach ($keys as $key) $unique[sprintf('%010d-%04d-%02d',$key[0],$key[1],$key[2])]=$key;
    ksort($unique);
    foreach ($unique as $key) {
        query('INSERT INTO suizo_cupos (agente_id,anio,mes,actualizado_en) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE id=id',$key);
        query('SELECT id FROM suizo_cupos WHERE agente_id=? AND anio=? AND mes=? FOR UPDATE',$key)->fetch();
    }
    return array_values($unique);
}
function recalculateMonths($keys) {
    $out=array();
    foreach ($keys as $key) {
        $from=sprintf('%04d-%02d-01',$key[1],$key[2]);
        $to=(new DateTime($from))->modify('+1 month')->format('Y-m-d');
        $sum=query('SELECT COALESCE(SUM(minutos_consumidos),0) FROM suizo_permisos WHERE agente_id=? AND fecha>=? AND fecha<? AND eliminado_en IS NULL AND estado=?',array($key[0],$from,$to,'DEVUELTO'))->fetchColumn();
        query('UPDATE suizo_cupos SET minutos_consumidos=?,actualizado_en=NOW() WHERE agente_id=? AND anio=? AND mes=?',array($sum,$key[0],$key[1],$key[2]));
        $out[]=query('SELECT agente_id,anio,mes,minutos_disponibles,minutos_consumidos FROM suizo_cupos WHERE agente_id=? AND anio=? AND mes=?',$key)->fetch();
    }
    return $out;
}
function auditChange($id,$userId,$action,$before,$after,$balances) {
    $json=json_encode(array('anterior'=>$before,'nuevo'=>$after,'cupos'=>$balances),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if ($json === false) throw new RuntimeException('No se pudo registrar la auditoría.');
    query('INSERT INTO suizo_auditoria (permiso_id,usuario_id,accion,fecha,detalle_json) VALUES (?,?,?,NOW(),?)',array($id,$userId,$action,$json));
}
function savePermit($data,$userId,$id=0,$version=0,$confirmReturn=false) {
    $values=permissionData($data);

    if (!getAgent($values['agente_id'])) throw new DomainException('El agente seleccionado no existe.');
    $pdo=db();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        $before=null;
        if ($id) {
            $before=query('SELECT * FROM suizo_permisos WHERE id=? FOR UPDATE',array($id))->fetch();
            if (!$before || $before['eliminado_en']) throw new DomainException('El permiso no existe o fue dado de baja.');
            if ((int)$before['version'] !== (int)$version) throw new DomainException('Otra persona modificó este permiso. Volvé al listado y abrilo nuevamente.');
        }
        $values=permissionState($values,$before,$confirmReturn);
        $keys=array(monthKey($values['agente_id'],$values['fecha']));
        if ($before) $keys[]=monthKey($before['agente_id'],$before['fecha']);
        $keys=lockMonths($keys);
        $args=array($values['agente_id'],$values['motivo'],$values['fecha'],$values['hora_salida'],$values['hora_llegada'],$values['minutos_consumidos'],$values['estado']);
        if ($id) {
            $args[]=$userId; $args[]=$id;
            query('UPDATE suizo_permisos SET agente_id=?,motivo=?,fecha=?,hora_salida=?,hora_llegada=?,minutos_consumidos=?,estado=?,actualizado_por=?,actualizado_en=NOW(),version=version+1 WHERE id=?',$args);
        } else {
            $args[]=$userId; $args[]=$userId; $args[]=$values['tipo_permiso'];
            query('INSERT INTO suizo_permisos (agente_id,motivo,fecha,hora_salida,hora_llegada,minutos_consumidos,estado,creado_por,actualizado_por,tipo_permiso,creado_en,actualizado_en) VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW())',$args);
            $id=(int)$pdo->lastInsertId();
        }
        $balances=recalculateMonths($keys);
        $after=query('SELECT * FROM suizo_permisos WHERE id=?',array($id))->fetch();
        $action=!$before?'GENERAR':($before['estado']==='GENERADO' && $after['estado']==='DEVUELTO'?'DEVOLVER':'EDITAR');
        auditChange($id,$userId,$action,$before,$after,$balances);
        $pdo->commit();
        return array('id'=>$id,'balances'=>$balances);
    } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
function deletePermit($id,$version,$userId) {
    $pdo=db(); $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED'); $pdo->beginTransaction();
    try {
        $before=query('SELECT * FROM suizo_permisos WHERE id=? FOR UPDATE',array($id))->fetch();
        if (!$before || $before['eliminado_en']) throw new DomainException('El permiso no existe o ya fue dado de baja.');
        if ((int)$before['version'] !== (int)$version) throw new DomainException('El permiso cambió. Actualizá el listado antes de darlo de baja.');
        $keys=lockMonths(array(monthKey($before['agente_id'],$before['fecha'])));
        query('UPDATE suizo_permisos SET eliminado_en=NOW(),eliminado_por=?,actualizado_por=?,actualizado_en=NOW(),version=version+1 WHERE id=?',array($userId,$userId,$id));
        $balances=recalculateMonths($keys);
        $after=query('SELECT * FROM suizo_permisos WHERE id=?',array($id))->fetch();
        auditChange($id,$userId,'BAJA',$before,$after,$balances);
        $pdo->commit();
    } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
function balance($agent,$date) {
    $key=monthKey($agent,$date);
    $b=query('SELECT minutos_disponibles,minutos_consumidos FROM suizo_cupos WHERE agente_id=? AND anio=? AND mes=?',$key)->fetch();
    if (!$b) $b=array('minutos_disponibles'=>180,'minutos_consumidos'=>0);
    $from=substr($date,0,7).'-01'; $to=(new DateTime($from))->modify('+1 month')->format('Y-m-d');
    $b['pendientes']=(int)query("SELECT COUNT(*) FROM suizo_permisos WHERE agente_id=? AND fecha>=? AND fecha<? AND estado='GENERADO' AND eliminado_en IS NULL",array($agent,$from,$to))->fetchColumn();
    return $b;
}
function weeklyHours($agent,$from,$to,&$daily=null) {
    period($from,$to);
    if (!getAgent($agent)) throw new DomainException('Seleccioná un agente válido.');
    query('SET @desde = ?',array($from));
    query('SET @hasta = ?',array($to));
    query('SET @agente = ?',array($agent));
    $sql=file_get_contents(SUIZO_ROOT.'/database/horas_semanales.sql');
    $sql=preg_replace('/^\s*--[^\r\n]*/m','',$sql);
    $sql=preg_replace('/^\s*SET\s+@(desde|hasta|agente)\s*=.*?;/mi','',$sql);
    $rows=array();
    foreach (explode(';',$sql) as $statement) {
        $statement=trim($statement);
        if ($statement==='') continue;
        $s=db()->query($statement);
        if (preg_match('/^SELECT\s/i',$statement)) $rows=$s->fetchAll();
        $s->closeCursor();
    }
    if (func_num_args()>3) {
        $daily=array();
        $marks=query('SELECT m.fecha, TIME(m.fechayhora) AS hora, m.tipo,
            d.segundos, d.marcas_sin_pareja, d.tramos_mayores_12h
            FROM tmp_as_marcas m JOIN tmp_as_diario d ON d.fecha=m.fecha
            ORDER BY m.fecha, m.id')->fetchAll();
        foreach ($marks as $mark) {
            $date=$mark['fecha'];
            if (!isset($daily[$date])) {
                $daily[$date]=array('seconds'=>(int)$mark['segundos'], 'unpaired'=>(int)$mark['marcas_sin_pareja'],
                    'long_pairs'=>(int)$mark['tramos_mayores_12h'], 'marks'=>array());
            }
            $daily[$date]['marks'][]=$mark['hora'].($mark['tipo']!==null && $mark['tipo']!=='' ? ' ('.$mark['tipo'].')' : '');
        }
    }
    return $rows;
}
