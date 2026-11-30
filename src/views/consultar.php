<div class="page-heading"><div><span class="eyebrow">CONTROL DE HORAS</span><h1>Horas realizadas</h1><p>Consultá los pares de fichajes y revisá las semanas incompletas.</p></div></div>
<section class="panel"><form method="get" class="hours-form"><input type="hidden" name="vista" value="consultar"><input type="hidden" name="buscar" value="1"><div class="filter-grid"><?php agentPicker($agent,'-consulta'); ?><div class="field"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?= e($from) ?>" required></div><div class="field"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?= e($to) ?>" required></div><button type="submit" class="button primary">Consultar</button></div></form></section>
<section class="panel"><div class="results-heading"><h2>Resumen semanal</h2><?php if($agent): ?><span class="pill neutral"><?= e($agent['APELLIDOYNOMBRE']) ?></span><?php endif; ?></div>
<?php if($weekly): ?>
<div class="form-actions">
    <a class="button primary" href="horas-pdf.php?reporte=<?= e($reportToken) ?>">Descargar PDF</a>
    <a class="button secondary" href="horas-excel.php?reporte=<?= e($reportToken) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <rect x="8" y="2" width="15" height="20" rx="2" fill="#107c41"/>
            <path d="M13 7h7m-7 5h7m-7 5h7m-4-10v10" stroke="#a8d5ba" stroke-width="1.2"/>
            <rect x="1" y="5" width="13" height="14" rx="2" fill="#075c30"/>
            <path d="m5 9 5 6m0-6-5 6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
        Descargar detalle diario en Excel
    </a>
</div><br>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Desde</th><th>Hasta</th><th>Horas</th><th>Marcas</th><th>Estado</th><th>Días a revisar</th></tr></thead><tbody><?php foreach($weekly as $r): ?><tr><td><?= e(date('d/m/Y',strtotime($r['desde']))) ?></td><td><?= e(date('d/m/Y',strtotime($r['hasta']))) ?><?= $r['semana_recortada']==='SI'?'<small>Semana parcial</small>':'' ?></td><td class="hours-number"><?= e($r['horas_semanales']) ?></td><td><?= e($r['cantidad_marcas']) ?></td><td><span class="status <?= $r['estado']==='OK'?'status-ok':'status-warning' ?>"><?= e($r['estado']) ?></span></td><td><?php if($r['dias_incompletos']): ?><small>Sin pareja: <?= e($r['dias_incompletos']) ?></small><?php endif; ?><?php if($r['dias_revisar_horarios']): ?><small>Más de 12 h: <?= e($r['dias_revisar_horarios']) ?></small><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><div class="empty-state"><h3>Seleccioná un agente y un período</h3><p>Los resultados se mostrarán aquí.</p></div><?php endif; ?>
<div class="results-note">Se suman pares 1–2, 3–4 de cada día, sin distinguir I/O. Las marcas sueltas no suman horas. No se reasignan fichajes de madrugada ni se descuentan licencias automáticamente. “OK” indica pares completos, no cumplimiento de la carga horaria.</div></section>
