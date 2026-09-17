<?php
require __DIR__.'/src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $user=currentUser();
    if (!$user) { http_response_code(401); echo json_encode(array('error'=>'La sesión venció. Volvé a ingresar.')); exit; }
    if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); exit; }
    $action=inputText($_GET,'action');
    $enabled=$action==='agents' ? (moduleEnabled('horas_tramites') || moduleEnabled('horas_realizadas')) : moduleEnabled('horas_tramites');
    if (!$enabled) { http_response_code(403); echo json_encode(array('error'=>'El módulo está deshabilitado.'),JSON_UNESCAPED_UNICODE); exit; }
    if ($action==='agents') {
        $term=inputText($_GET,'q');
        if (mb_strlen($term,'UTF-8')<2 || mb_strlen($term,'UTF-8')>60) $rows=array();
        elseif (ctype_digit($term)) $rows=query('SELECT IDRELOJ,NRODOC,APELLIDOYNOMBRE FROM legajos WHERE NRODOC=? ORDER BY APELLIDOYNOMBRE LIMIT 20',array($term))->fetchAll();
        else {
            $term=str_replace(array('!','%','_'),array('!!','!%','!_'),$term);
            $rows=query("SELECT IDRELOJ,NRODOC,APELLIDOYNOMBRE FROM legajos WHERE APELLIDOYNOMBRE LIKE ? ESCAPE '!' ORDER BY APELLIDOYNOMBRE LIMIT 20",array('%'.$term.'%'))->fetchAll();
        }
        echo json_encode(array('agents'=>$rows),JSON_UNESCAPED_UNICODE);
    } elseif ($action==='balance') {
        $agent=positiveId(inputText($_GET,'agente')); $date=inputText($_GET,'fecha');
        if (!$agent || !validDate($date) || !getAgent($agent)) throw new DomainException('Seleccioná agente y fecha válidos.');
        echo json_encode(balance($agent,$date));
    } else { http_response_code(404); echo json_encode(array('error'=>'Consulta no disponible.')); }
} catch (Exception $ex) { http_response_code($ex instanceof DomainException?422:503); echo json_encode(array('error'=>publicError($ex)),JSON_UNESCAPED_UNICODE); }
