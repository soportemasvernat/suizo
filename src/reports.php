<?php
function rememberWeeklyReport($agent,$from,$to,$rows,$user,$daily=null) {
    if (!isset($_SESSION['weekly_reports']) || !is_array($_SESSION['weekly_reports'])) $_SESSION['weekly_reports']=array();
    foreach ($_SESSION['weekly_reports'] as $key=>$report) {
        if (time()-(int)$report['created']>1800) unset($_SESSION['weekly_reports'][$key]);
    }
    while (count($_SESSION['weekly_reports'])>=5) array_shift($_SESSION['weekly_reports']);
    $token=bin2hex(suizoRandomBytes(16));
    $_SESSION['weekly_reports'][$token]=array('created'=>time(),'generated_at'=>date('d/m/Y H:i:s'),
        'user_id'=>(int)$user['CODUSUARIO'],'user_name'=>$user['NOMBRE'],
        'agent'=>$agent,'from'=>$from,'to'=>$to,'rows'=>$rows,'daily'=>$daily);
    return $token;
}
function getWeeklyReport($token,$userId) {
    if (!preg_match('/^[a-f0-9]{32}$/D',$token) || !isset($_SESSION['weekly_reports'][$token])) throw new DomainException('Realizá la consulta de horas antes de exportar.');
    $report=$_SESSION['weekly_reports'][$token];
    if ((int)$report['user_id']!==(int)$userId || time()-(int)$report['created']>1800) throw new DomainException('El resultado para exportar venció. Volvé a consultar las horas.');
    return $report;
}
