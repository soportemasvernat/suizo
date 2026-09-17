<?php
require __DIR__.'/src/bootstrap.php';
$error=''; $name=inputText($_POST,'nombre');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        checkCsrf();
        if ($name==='' || mb_strlen($name,'UTF-8')>40 || !isset($_POST['clave']) || !is_string($_POST['clave']) || strlen($_POST['clave'])>256) throw new DomainException('Ingresá tu usuario y contraseña.');
        loginAttempt($name);
        $u=query('SELECT CODUSUARIO,NOMBRE,CLAVE,HABILITA,CADUCA FROM usuarios WHERE NOMBRE=?',array($name))->fetch();
        if (!$u || !suizoHashEquals(strtolower(trim($u['CLAVE'])),md5($_POST['clave']))) throw new DomainException('Usuario o contraseña incorrectos.');
        $problem=accountProblem($u,date('Y-m-d'));
        if ($problem) throw new DomainException($problem);
        loginAttempt($name,true);
        session_regenerate_id(true); $_SESSION['user_id']=(int)$u['CODUSUARIO']; $_SESSION['last_activity']=time(); $_SESSION['csrf']=bin2hex(suizoRandomBytes(32));
        redirect('index.php');
    } catch (Exception $ex) { $error=publicError($ex); }
}
$flash=isset($_SESSION['flash'])?$_SESSION['flash']:null; unset($_SESSION['flash']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ingresar | Suizo-Web</title><link rel="icon" href="favicon.ico"><link rel="stylesheet" href="assets/app.css"><link rel="stylesheet" href="assets/module.css"></head>
<body class="login-body"><main class="login-panel"><a class="login-brand" href="login.php"><img src="suizo.ico" alt="" width="52" height="52"><span>Suizo-Web<small>GESTIÓN DE HORAS</small></span></a><span class="eyebrow">RECURSOS HUMANOS</span><h1>Bienvenido.</h1><p class="muted">Ingresá con tu usuario del hospital.</p>
<?php if($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if($flash): ?><div class="alert warning" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<form method="post" action="login.php"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><div class="field"><label for="nombre">Usuario</label><input id="nombre" name="nombre" value="<?= e($name) ?>" autocomplete="username" maxlength="40" required autofocus></div><div class="field"><label for="clave">Contraseña</label><input id="clave" name="clave" type="password" autocomplete="current-password" maxlength="256" required></div><button class="button primary" type="submit">Ingresar</button></form><p class="login-footer"><img src="assets/hospital-logo.png" alt="" width="18" height="18"> Hospital Delicia Concepción Masvernat</p></main></body></html>
