<?php
require __DIR__.'/src/bootstrap.php';
$user=requireUser(); requireModule('horas_tramites'); $error=''; $p=null; $b=null;
try {
    $p=getPermit(positiveId(inputText($_GET,'id')));
    if (!$p) { http_response_code(404); throw new DomainException('El permiso no existe.'); }
    $b=balance($p['agente_id'],$p['fecha']);
} catch (Exception $ex) { $error=publicError($ex); }
$flash=isset($_SESSION['flash'])?$_SESSION['flash']:null; unset($_SESSION['flash']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Permiso de salida<?= $p?' #'.e($p['id']):'' ?> | Suizo-Web</title><link rel="icon" href="favicon.ico"><link rel="stylesheet" href="assets/app.css"><link rel="stylesheet" href="assets/module.css"><link rel="stylesheet" href="assets/ticket.css"><script src="assets/ticket.js" defer></script></head><body class="ticket-page">
<div class="ticket-toolbar"><a class="button secondary" href="index.php?vista=cargar">Volver a permisos</a><?php if($p && !$p['eliminado_en']): ?><a class="button secondary" href="index.php?vista=cargar&amp;editar=<?= e($p['id']) ?>">Editar / devolver</a><button type="button" class="button primary" id="imprimir">Imprimir ticket</button><?php endif; ?></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><?php if($flash): ?><div class="alert <?= e($flash['type']) ?> no-print" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if($p): ?>
<?php if($b): ?><div class="ticket-balance no-print">Cupo <?= e(substr($p['fecha'],0,7)) ?>: <?= e(minutesLabel($b['minutos_disponibles'])) ?> · Consumido: <?= e(minutesLabel($b['minutos_consumidos'])) ?> · Pendientes de devolución: <?= e($b['pendientes']) ?><?php if($b['minutos_consumidos']>$b['minutos_disponibles']): ?><strong> Atención: cupo mensual excedido.</strong><?php endif; ?></div><?php endif; ?>
<article class="ticket"><header><img class="ticket-hospital-logo" src="assets/hospital-logo.png" alt="Logo del hospital" width="24" height="24"><p>Secretaría de Salud Pública de Entre Ríos</p><p>Hospital Delicia C. Masvernat</p><h1>PERMISO DE SALIDA</h1><p>N.º <?= e($p['id']) ?> · <?= $p['eliminado_en']?'DADO DE BAJA':e($p['estado']) ?></p></header>
<?php if($p['eliminado_en']): ?><h2 class="cancelled">ANULADO · NO VÁLIDO</h2><?php endif; ?>
<p><strong>SOLICITADO POR:</strong><br><?= e($p['APELLIDOYNOMBRE']) ?></p><p>DNI: <?= e($p['NRODOC']) ?> · Legajo: <?= e($p['agente_id']) ?></p><p><strong>MOTIVO:</strong><br><?= nl2br(e($p['motivo'])) ?></p><p><strong>FECHA:</strong> <?= e(date('d/m/Y',strtotime($p['fecha']))) ?></p><p><strong>Hora de salida:</strong> <?= e(substr($p['hora_salida'],0,5)) ?></p><p><strong>Hora de llegada:</strong> <?= $p['hora_llegada']?e(substr($p['hora_llegada'],0,5)):'........................' ?></p><div class="signature">FIRMA DEL SOLICITANTE</div><div class="signature">FIRMA DEL JEFE DE SERVICIO</div><div class="ticket-issued">Generado: <?= e($p['creado_en']) ?><br>Usuario: <?= e($p['creador']) ?></div></article><p class="print-hint no-print">Papel de 80 mm. En el diálogo de impresión, desactivá encabezados y pies y usá escala 100 %.</p><?php endif; ?>
</body></html>
