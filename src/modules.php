<?php
function moduleEnabled($name) {
    static $modules=null;
    if ($modules===null) {
        $config=@parse_ini_file(SUIZO_ROOT.'/param.ini',true,INI_SCANNER_RAW);
        $modules=is_array($config) && isset($config['modulos']) && is_array($config['modulos']) ? $config['modulos'] : array();
    }
    return isset($modules[$name]) && trim($modules[$name])==='1';
}
function viewEnabled($view) {
    if ($view==='inicio') return true;
    $map=array('cargar'=>'horas_tramites','consultar'=>'horas_realizadas','auditoria'=>'auditoria');
    return isset($map[$view]) && moduleEnabled($map[$view]);
}
function requireModule($module) {
    if (moduleEnabled($module)) return;
    http_response_code(403);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Módulo no disponible | Suizo-Web</title><link rel="stylesheet" href="assets/app.css"><link rel="stylesheet" href="assets/module.css"></head><body class="login-body"><main class="login-panel"><h1>Módulo deshabilitado</h1><p class="muted">Este módulo no está habilitado para su uso.</p><a class="button primary" href="index.php">Volver al inicio</a></main></body></html>';
    exit;
}
