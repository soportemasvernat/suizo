<?php
// Sin bootstrap ni conexión a base. Compatible con PHP 5.4.
require dirname(__DIR__).'/src/domain.php';
$count=0;
function check($ok,$message) { global $count; if (!$ok) throw new RuntimeException($message); $count++; }
function rejected($callback,$message) { try { $callback(); } catch (DomainException $e) { check(true,$message); return; } check(false,$message); }
$data=array('tipo_permiso'=>'A','agente_id'=>'1','fecha'=>'2026-11-04','motivo'=>'Trámite','hora_salida'=>'07:00','hora_llegada'=>'09:00');
$a=permissionData($data);
$generated=permissionState($a,null,false);
check($generated['estado']==='GENERADO' && $generated['minutos_consumidos']===0,'A no consume al generar');
$returned=permissionState($a,$generated,true);
check($returned['estado']==='DEVUELTO' && $returned['minutos_consumidos']===120,'A consume 120 minutos al devolver');
$data['hora_llegada']='10:00';
$edited=permissionState(permissionData($data),$returned,false);
check($edited['estado']==='DEVUELTO' && $edited['minutos_consumidos']===180,'Editar devuelto recalcula');
$data['hora_llegada']='';
rejected(function()use($data){permissionData($data);},'A exige entrada efectiva');
$data['hora_llegada']='06:00';
rejected(function()use($data){permissionData($data);},'A rechaza entrada anterior');
$data['hora_llegada']='09:00';$data['modo_regreso']='duracion';
rejected(function()use($data){permissionData($data);},'A no acepta duración');
$data['tipo_permiso']='B';$data['modo_regreso']='hora';$data['hora_llegada']='';
$b=permissionData($data);$bg=permissionState($b,null,false);
check($bg['estado']==='GENERADO' && $bg['hora_llegada']===null,'B admite regreso opcional');
rejected(function()use($b,$bg){permissionState($b,$bg,true);},'B exige llegada al devolver');
$data['modo_regreso']='duracion';$data['duracion_horas']='2';$data['duracion_minutos']='15';
$b=permissionData($data);
check($b['hora_llegada']==='09:15:00','B calcula duración');
check(permissionState($b,$bg,true)['minutos_consumidos']===135,'B consume al devolver');
rejected(function()use($b,$generated){permissionState($b,$generated,false);},'No permite cambiar A a B');
rejected(function()use($a,$bg){permissionState($a,$bg,true);},'No permite cambiar B a A al devolver');
rejected(function()use($a){permissionState($a,null,true);},'No permite generar directamente devuelto');
$data['tipo_permiso']='X';
rejected(function()use($data){permissionData($data);},'Rechaza tipos inválidos');
echo "OK: ".$count." verificaciones sin base de datos.\n";
