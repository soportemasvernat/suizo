<?php
require __DIR__.'/src/bootstrap.php';
$user=requireUser();
requireModule('horas_realizadas');
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); exit; }
try {
    $report=getWeeklyReport(inputText($_GET,'reporte'),$user['CODUSUARIO']);
    require __DIR__.'/src/pdf.php';
    $content=renderWeeklyPdf($report);
    $filename='Suizo-Web_horas_agente-'.(int)$report['agent']['IDRELOJ'].'_'.$report['from'].'_'.$report['to'].'.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Content-Length: '.strlen($content));
    echo $content;
} catch (Exception $ex) {
    $message=$ex instanceof DomainException ? $ex->getMessage() : 'No se pudo generar el PDF. Consultá al administrador.';
    if (!($ex instanceof DomainException)) error_log('Suizo-Web PDF: '.$ex->getMessage());
    flash($message,'warning');
    redirect('index.php?vista=consultar');
}
