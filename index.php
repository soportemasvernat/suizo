<?php
require __DIR__.'/src/bootstrap.php';
$user=requireUser();
$titles=array('inicio'=>'Inicio','cargar'=>'Horas de trámites','consultar'=>'Horas realizadas','auditoria'=>'Auditoría');
$view=inputText($_GET,'vista','inicio'); if (!isset($titles[$view])) $view='inicio';
if ($_SERVER['REQUEST_METHOD']==='POST') $view='cargar';
$moduleMap=array('cargar'=>'horas_tramites','consultar'=>'horas_realizadas','auditoria'=>'auditoria');
if (isset($moduleMap[$view])) requireModule($moduleMap[$view]);
$reportToken='';
$error=''; $rows=array(); $weekly=array(); $audits=array(); $total=0; $edit=null; $agent=null;
$form=array('tipo_permiso'=>'','agente_id'=>'','motivo'=>'','fecha'=>date('Y-m-d'),'hora_salida'=>date('H:i'),'hora_llegada'=>'','modo_regreso'=>'hora','duracion_horas'=>'0','duracion_minutos'=>'0','estado'=>'GENERADO','version'=>0,'id'=>0);
$from=inputText($_GET,'desde',date('Y-m-01')); $to=inputText($_GET,'hasta',date('Y-m-d'));
$term=inputText($_GET,'q'); $status=inputText($_GET,'estado','ACTIVOS');
$page=max(1,min(100000,positiveId(inputText($_GET,'pagina','1'))));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $view='cargar'; $action=inputText($_POST,'action');
    try {
        checkCsrf();
        if ($action==='save' || $action==='return') {
            $id=positiveId(inputText($_POST,'id')); $version=positiveId(inputText($_POST,'version'));
            $saved=savePermit($_POST,$user['CODUSUARIO'],$id,$version,$action==='return');
            $warning=false;
            foreach ($saved['balances'] as $b) if ((int)$b['minutos_consumidos']>(int)$b['minutos_disponibles']) $warning=true;
            flash($warning?'Permiso guardado. Atención: el consumo mensual supera el cupo disponible.':'Permiso guardado correctamente.',$warning?'warning':'success');
            redirect('ticket.php?id='.$saved['id']);
        } elseif ($action==='delete') {
            deletePermit(positiveId(inputText($_POST,'id')),positiveId(inputText($_POST,'version')),$user['CODUSUARIO']);
            flash('Permiso dado de baja. El consumo mensual fue recalculado.');
            redirect('index.php?vista=cargar');
        } else throw new DomainException('Acción no disponible.');
    } catch (Exception $ex) {
        $error=publicError($ex);
        if ($action==='save' || $action==='return') foreach (array_keys($form) as $key) $form[$key]=inputText($_POST,$key,(string)$form[$key]);
    }
}
try {
    if ($view==='cargar') {
        if ($_SERVER['REQUEST_METHOD']!=='POST' && positiveId(inputText($_GET,'editar'))) {
            $edit=getPermit(positiveId(inputText($_GET,'editar')));
            if (!$edit || $edit['eliminado_en']) throw new DomainException('El permiso no existe o fue dado de baja.');
            foreach (array_keys($form) as $key) if (array_key_exists($key,$edit)) $form[$key]=$edit[$key];
            $form['hora_salida']=substr($form['hora_salida'],0,5); $form['hora_llegada']=$form['hora_llegada']?substr($form['hora_llegada'],0,5):'';
        }
        if (positiveId($form['id'])) {
            $currentPermit=getPermit(positiveId($form['id']));
            if ($currentPermit) { $form['estado']=$currentPermit['estado']; $form['tipo_permiso']=$currentPermit['tipo_permiso']; }
        }
        if (positiveId($form['agente_id'])) $agent=getAgent($form['agente_id']);
        period($from,$to);
        $where='p.fecha>=? AND p.fecha<=?'; $args=array($from,$to);
        if (!in_array($status,array('ACTIVOS','GENERADO','DEVUELTO','BAJAS'),true)) $status='ACTIVOS';
        $where.=$status==='BAJAS'?' AND p.eliminado_en IS NOT NULL':' AND p.eliminado_en IS NULL';
        if (in_array($status,array('GENERADO','DEVUELTO'),true)) { $where.=' AND p.estado=?'; $args[]=$status; }
        if ($term!=='') {
            $where.=" AND (l.APELLIDOYNOMBRE LIKE ? ESCAPE '!' OR CAST(l.NRODOC AS CHAR)=?)";
            $args[]='%'.str_replace(array('!','%','_'),array('!!','!%','!_'),$term).'%'; $args[]=$term;
        }
        $total=(int)query('SELECT COUNT(*) FROM suizo_permisos p JOIN legajos l ON l.IDRELOJ=p.agente_id WHERE '.$where,$args)->fetchColumn();
        $page=min($page,max(1,(int)ceil($total/25)));
        $rows=query('SELECT p.*,l.APELLIDOYNOMBRE,l.NRODOC FROM suizo_permisos p JOIN legajos l ON l.IDRELOJ=p.agente_id WHERE '.$where.' ORDER BY p.fecha DESC,p.id DESC LIMIT 25 OFFSET '.(($page-1)*25),$args)->fetchAll();
    } elseif ($view==='consultar' && isset($_GET['buscar'])) {
        $id=positiveId(inputText($_GET,'agente_id'));
        $agent=getAgent($id);
        if (!$agent) throw new DomainException('Seleccioná un agente de los resultados.');
        $weekly=weeklyHours($id,$from,$to,$daily);
        if ($weekly) $reportToken=rememberWeeklyReport($agent,$from,$to,$weekly,$user,$daily);
    } elseif ($view==='auditoria') {
        period($from,$to); $auditId=positiveId(inputText($_GET,'permiso'));
        $where='a.fecha>=? AND a.fecha<DATE_ADD(?,INTERVAL 1 DAY)'; $args=array($from,$to);
        if ($auditId) {$where.=' AND a.permiso_id=?'; $args[]=$auditId;}
        $total=(int)query('SELECT COUNT(*) FROM suizo_auditoria a WHERE '.$where,$args)->fetchColumn();
        $page=min($page,max(1,(int)ceil($total/25)));
        $audits=query('SELECT a.*,u.NOMBRE FROM suizo_auditoria a JOIN usuarios u ON u.CODUSUARIO=a.usuario_id WHERE '.$where.' ORDER BY a.id DESC LIMIT 25 OFFSET '.(($page-1)*25),$args)->fetchAll();
    }
} catch (Exception $ex) { if (!$error) $error=publicError($ex); }
$flash=isset($_SESSION['flash'])?$_SESSION['flash']:null; unset($_SESSION['flash']);
require __DIR__.'/src/header.php';
if ($error) echo '<div class="alert error" role="alert">'.e($error).'</div>';
if ($flash) echo '<div class="alert '.e($flash['type']).'" role="status">'.e($flash['text']).'</div>';
require __DIR__.'/src/views/'.$view.'.php';
require __DIR__.'/src/footer.php';
