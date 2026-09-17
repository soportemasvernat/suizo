<?php
// Solo CLI. No carga credenciales ni se conecta a la base.
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$ok=true;
function checkEnv($label,$pass) {
    global $ok;
    echo ($pass?'OK   ':'FALTA').' '.$label.PHP_EOL;
    if (!$pass) $ok=false;
}
echo 'Suizo-Web 1.0.1 - PHP '.PHP_VERSION.PHP_EOL;
checkEnv('PHP >= 5.4',version_compare(PHP_VERSION,'5.4.0','>='));
foreach(array('pdo_mysql','mbstring','json','session','zlib') as $ext) checkEnv('Extension '.$ext,extension_loaded($ext));
checkEnv('Tokens seguros (OpenSSL o /dev/urandom)',function_exists('openssl_random_pseudo_bytes') || is_readable('/dev/urandom'));
$root=dirname(__DIR__);
$config=getenv('SUIZO_CONFIG');
if (!$config) $config=strncasecmp(PHP_OS,'WIN',3)===0 ? dirname(dirname($root)).'/config_suizo/config.php' : '/etc/suizo/config.php';
checkEnv('Configuracion privada legible',is_readable($config));
checkEnv('param.ini legible',is_readable($root.'/param.ini'));
checkEnv('FPDF incluido',is_readable($root.'/lib/fpdf.php'));
checkEnv('Logo PNG incluido',is_readable($root.'/assets/hospital-logo.png'));
checkEnv('Directorio login_attempts existente',is_dir(dirname($config).'/login_attempts'));
echo 'Nota: ejecutar como root no verifica permisos del usuario Apache. No se consulto la base.'.PHP_EOL;
exit($ok?0:1);
