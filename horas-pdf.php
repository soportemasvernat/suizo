<?php
require __DIR__.'/src/bootstrap.php';
$user=requireUser();
requireModule('horas_realizadas');
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); exit; }
try {
    $report=getWeeklyReport(inputText($_GET,'reporte'),$user['CODUSUARIO']);
    $autoloads=array(__DIR__.'/vendor/autoload.php',dirname(__DIR__).'/vendor/autoload.php');
    foreach ($autoloads as $autoload) {
        if (is_file($autoload)) { require_once $autoload; if (class_exists('Dompdf\\Dompdf')) break; }
    }
    if (!class_exists('Dompdf\\Dompdf')) throw new RuntimeException('La exportación PDF no está disponible. Consultá al administrador.');
    $temp=dirname(configPath()).'/pdf-cache';
    if (!is_dir($temp) && !mkdir($temp,0700,true) && !is_dir($temp)) throw new RuntimeException('No se pudo preparar el PDF. Consultá al administrador.');
    $options=new Dompdf\Options();
    $options->set('isRemoteEnabled',false);
    $options->set('isPhpEnabled',false);
    $options->set('isJavascriptEnabled',false);
    $options->set('defaultFont','DejaVu Sans');
    $options->set('tempDir',$temp);
    $options->set('fontCache',$temp);
    $options->set('chroot',__DIR__);
    $hospitalLogo='data:image/png;base64,'.base64_encode(file_get_contents(__DIR__.'/assets/hospital-logo.png'));
    ob_start();
    require __DIR__.'/src/views/horas-pdf.php';
    $html=ob_get_clean();
    $pdf=new Dompdf\Dompdf($options);
    $pdf->loadHtml($html,'UTF-8');
    $pdf->setPaper('A4','landscape');
    $pdf->render();
    $canvas=$pdf->getCanvas();
    $font=$pdf->getFontMetrics()->getFont('DejaVu Sans','normal');
    $canvas->page_text(730,570,'{PAGE_NUM} / {PAGE_COUNT}',$font,8,array(0.4,0.4,0.4));
    $content=$pdf->output();
    $filename='Suizo-Web_horas_agente-'.(int)$report['agent']['IDRELOJ'].'_'.$report['from'].'_'.$report['to'].'.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Content-Length: '.strlen($content));
    echo $content;
} catch (Throwable $ex) {
    if (ob_get_level()) ob_end_clean();
    $message=$ex instanceof DomainException ? $ex->getMessage() : 'No se pudo generar el PDF. Consultá al administrador.';
    if (!($ex instanceof DomainException)) error_log('Suizo-Web PDF: '.get_class($ex).' code='.$ex->getCode());
    flash($message,'warning');
    redirect('index.php?vista=consultar');
}
