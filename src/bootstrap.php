<?php
define('SUIZO_ROOT', dirname(__DIR__));
define('SUIZO_VERSION', trim(file_get_contents(SUIZO_ROOT.'/VERSION')));
date_default_timezone_set('America/Argentina/Buenos_Aires');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
header('Cache-Control: no-store, private');
session_name('SUIZO_SESSION');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$cookiePath = rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])), '/').'/';
session_set_cookie_params(0, $cookiePath, '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
session_start();
require __DIR__.'/compat.php';
require __DIR__.'/domain.php';
require __DIR__.'/repository.php';
require __DIR__.'/modules.php';
require __DIR__.'/reports.php';
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(suizoRandomBytes(32));
    return $_SESSION['csrf'];
}
function checkCsrf() {
    $token = inputText($_POST, 'csrf');
    if ($token === '' || !suizoHashEquals(csrf(), $token)) throw new DomainException('La sesión del formulario venció. Recargá la página e intentá nuevamente.');
}
function configPath() {
    $override = getenv('SUIZO_CONFIG');
    if ($override) return $override;
    return strncasecmp(PHP_OS,'WIN',3)===0 ? dirname(dirname(SUIZO_ROOT)).'/config_suizo/config.php' : '/etc/suizo/config.php';
}
function db() {
    static $pdo;
    if ($pdo) return $pdo;
    $path = configPath();
    if (!is_file($path)) throw new RuntimeException('El sistema aún no está conectado. Falta completar la configuración privada.');
    $cfg = require $path;
    if (!is_array($cfg) || empty($cfg['password'])) throw new RuntimeException('El sistema aún no está conectado. Falta completar la contraseña de la base de datos.');
    try {
        $pdo = new PDO('mysql:host='.$cfg['host'].';port='.(int)$cfg['port'].';dbname='.$cfg['database'].';charset=utf8mb4', $cfg['username'], $cfg['password'],
            array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT=>5));
        $pdo->exec("SET SESSION time_zone = '-03:00'");
    } catch (PDOException $ex) { throw new RuntimeException('No se pudo conectar a la base de datos. Consultá al administrador.'); }
    return $pdo;
}
function query($sql, $args = array()) {
    $s = db()->prepare($sql); $s->execute($args); return $s;
}
function flash($text, $type = 'success') { $_SESSION['flash'] = array('text'=>$text,'type'=>$type); }
function redirect($location) { header('Location: '.$location, true, 303); exit; }
function currentUser() {
    if (!isset($_SESSION['user_id'])) return null;
    if (empty($_SESSION['last_activity']) || time()-$_SESSION['last_activity'] > 3600) {
        unset($_SESSION['user_id']); flash('Tu sesión venció por inactividad. Volvé a ingresar.', 'warning'); return null;
    }
    $user = query('SELECT CODUSUARIO,NOMBRE,HABILITA,CADUCA FROM usuarios WHERE CODUSUARIO = ?', array($_SESSION['user_id']))->fetch();
    $problem = $user ? accountProblem($user,date('Y-m-d')) : 'El usuario ya no está disponible.';
    if ($problem) { unset($_SESSION['user_id']); flash($problem,'warning'); return null; }
    $_SESSION['last_activity'] = time();
    return $user;
}
function requireUser() {
    try { $user = currentUser(); } catch (Exception $ex) { flash('No se pudo validar la sesión. Intentá nuevamente.', 'warning'); $user = null; }
    if (!$user) redirect('login.php');
    return $user;
}
function publicError($ex) {
    if ($ex instanceof PDOException) {
        if ($ex->getCode() === '42S02') return 'Falta instalar las tablas de Suizo-Web. Consultá al administrador.';
        return 'No se pudo completar la operación. No se guardaron cambios. Intentá nuevamente.';
    }
    if ($ex instanceof DomainException || $ex instanceof RuntimeException) return $ex->getMessage();
    return 'No se pudo completar la operación.';
}
function throttleFile($name) {
    $dir = dirname(configPath()).'/login_attempts';
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('No se pudo habilitar el ingreso. Consultá al administrador.');
    return $dir.'/'.hash('sha256', (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'local').'|'.mb_strtolower($name,'UTF-8')).'.json';
}
function loginAttempt($name, $reset = false) {
    $handle = fopen(throttleFile($name), 'c+');
    if (!$handle || !flock($handle, LOCK_EX)) throw new RuntimeException('No se pudo validar el ingreso. Intentá nuevamente.');
    try {
        $data = json_decode(stream_get_contents($handle),true);
        if (!is_array($data) || time()-(int)$data['start'] >= 300) $data=array('start'=>time(),'count'=>0);
        if ($reset) $data=array('start'=>time(),'count'=>0);
        else {
            if ($data['count'] >= 5) throw new DomainException('Se alcanzó el límite de intentos. Esperá cinco minutos y volvé a intentar.');
            $data['count']++;
        }
        ftruncate($handle,0); rewind($handle); fwrite($handle,json_encode($data)); fflush($handle);
    } catch (Exception $ex) { flock($handle,LOCK_UN); fclose($handle); throw $ex; }
    flock($handle,LOCK_UN); fclose($handle);
}
