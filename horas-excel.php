<?php
require __DIR__.'/src/bootstrap.php';
$user=requireUser();
requireModule('horas_realizadas');
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); exit; }

try {
    $report=getWeeklyReport(inputText($_GET,'reporte'),$user['CODUSUARIO']);
    if (!isset($report['daily'])) throw new DomainException('Volvé a consultar las horas para descargar el detalle diario.');
    require __DIR__.'/src/excel.php';
    $content=renderDailyExcel($report);
    $filename='Suizo-Web_detalle_agente-'.(int)$report['agent']['IDRELOJ'].'_'.$report['from'].'_'.$report['to'].'.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: private, no-store');
    header('Content-Length: '.strlen($content));
    echo $content;
} catch (Exception $ex) {
    $message=$ex instanceof DomainException ? $ex->getMessage() : 'No se pudo generar el Excel. Consultá al administrador.';
    if (!($ex instanceof DomainException)) error_log('Suizo-Web Excel: '.$ex->getMessage());
    flash($message,'warning');
    redirect('index.php?vista=consultar');
}
