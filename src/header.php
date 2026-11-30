<?php
function icon($name) {
 $paths=array('home'=>'<path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/>','file'=>'<path d="M14 3H5v18h14V8zM14 3v6h5M8 13h8M8 17h5"/>','clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>','audit'=>'<path d="M9 5h11M9 12h11M9 19h11M3 5h1M3 12h1M3 19h1"/>','menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>','arrow'=>'<path d="M5 12h14m-5-5 5 5-5 5"/>');
 return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
}
function agentPicker($agent,$suffix='') {
 $id=$agent?$agent['IDRELOJ']:'';
 $label=$agent?$agent['APELLIDOYNOMBRE'].' · DNI '.$agent['NRODOC']:'';
 echo '<div class="field agent-picker"><label for="agent-search'.e($suffix).'">Agente · DNI o apellido</label><input id="agent-search'.e($suffix).'" class="agent-search" value="'.e($label).'" placeholder="Escribí un DNI completo o un apellido" autocomplete="off" maxlength="100" required aria-describedby="agent-hint'.e($suffix).'"><input type="hidden" name="agente_id" class="agent-id" value="'.e($id).'"><div class="agent-results" hidden></div><small id="agent-hint'.e($suffix).'" class="agent-feedback" aria-live="polite">'.($agent?'Agente seleccionado.':'Escribí al menos dos caracteres y seleccioná un resultado.').'</small></div>';
}
function pagination($page,$total) {
 $pages=max(1,(int)ceil($total/25)); if ($pages<2) return;
 echo '<nav class="pagination" aria-label="Páginas"><span>Página '.e($page).' de '.e($pages).'</span>';
 foreach(array($page-1=>'Anterior',$page+1=>'Siguiente') as $n=>$label) if($n>=1 && $n<=$pages) {
 $params=$_GET; unset($params['editar']); $params['pagina']=$n; echo '<a class="button secondary" href="?'.e(http_build_query($params)).'">'.e($label).'</a>';
 } echo '</nav>';
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#c52832"><title><?= e($titles[$view]) ?> | Suizo-Web</title><link rel="icon" href="favicon.ico"><link rel="stylesheet" href="assets/app.css"><link rel="stylesheet" href="assets/module.css?v=<?= e(filemtime(SUIZO_ROOT.'/assets/module.css')) ?>"><script src="assets/app.js" defer></script><script src="assets/module.js" defer></script><script src="assets/return-time.js?v=<?= e(filemtime(SUIZO_ROOT.'/assets/return-time.js')) ?>" defer></script></head>
<body><a class="skip-link" href="#contenido">Saltar al contenido</a><div class="shell"><aside class="sidebar" id="menu-principal" aria-label="Menú principal"><a class="brand" href="index.php"><img src="suizo.ico" alt="" width="40" height="40"><span>Suizo<span class="brand-light">-Web</span><small>GESTIÓN DE HORAS</small></span></a><div class="hospital-brand"><img src="assets/hospital-logo.png" alt="" width="20" height="20"><span>Hospital Delicia C. Masvernat</span></div><div class="nav-label">ESPACIO DE TRABAJO</div><nav>
<?php foreach(array('inicio'=>'home','cargar'=>'file','consultar'=>'clock','auditoria'=>'audit') as $key=>$symbol): if (!viewEnabled($key)) continue; ?><a href="?vista=<?= e($key) ?>" class="nav-link <?= $view===$key?'active':'' ?>" <?= $view===$key?'aria-current="page"':'' ?>><?= icon($symbol) ?><span><?= e($titles[$key]) ?></span></a><?php endforeach; ?>
</nav><div class="sidebar-bottom"><span class="local-dot"></span> Recursos Humanos <span class="version">v<?= e(SUIZO_VERSION) ?></span></div></aside><button class="menu-overlay" tabindex="-1" aria-label="Cerrar menú" hidden></button><div class="workspace"><header class="topbar"><button type="button" class="menu-toggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="menu-principal"><?= icon('menu') ?></button><div class="breadcrumb">Suizo-Web <span>/</span><strong><?= e($titles[$view]) ?></strong></div><div class="session-user"><span><?= e($user['NOMBRE']) ?></span><form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button class="button secondary small-button" type="submit">Salir</button></form></div></header><main id="contenido" tabindex="-1">
