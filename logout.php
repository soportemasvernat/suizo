<?php
require __DIR__.'/src/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
try { checkCsrf(); } catch (Exception $ex) { http_response_code(403); exit('Solicitud inválida.'); }
$_SESSION=array();
if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); }
session_destroy();
redirect('login.php');
