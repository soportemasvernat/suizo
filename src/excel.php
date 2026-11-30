<?php
function excelTextCell($value) {
    $value=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',$value);
    return '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value,ENT_XML1|ENT_QUOTES,'UTF-8').'</t></is></c>';
}

function renderDailyExcel($report) {
    $namespace='http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $relationships='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $packageRelationships='http://schemas.openxmlformats.org/package/2006/relationships';
    $sheet='<worksheet xmlns="'.$namespace.'"><cols>'
        .'<col min="1" max="2" width="15" customWidth="1"/>'
        .'<col min="3" max="3" width="55" customWidth="1"/>'
        .'<col min="4" max="5" width="14" customWidth="1"/>'
        .'<col min="6" max="6" width="37" customWidth="1"/>'
        .'</cols><sheetData><row>'.excelTextCell('Agente').excelTextCell($report['agent']['APELLIDOYNOMBRE']).'</row>';
    $columns=array('Fecha','Semana desde','Fichajes (tipo)','Marcas','Horas','Observaciones');
    $sheet.='<row>'.implode('',array_map('excelTextCell',$columns)).'</row>';

    $days=new DatePeriod(new DateTime($report['from']),new DateInterval('P1D'),
        new DateTime($report['to'].' +1 day'));
    foreach ($days as $date) {
        $key=$date->format('Y-m-d');
        $day=isset($report['daily'][$key]) ? $report['daily'][$key]
            : array('seconds'=>0,'unpaired'=>0,'long_pairs'=>0,'marks'=>array());
        $notes=array();
        if (!$day['marks']) $notes[]='Sin fichajes';
        if ($day['unpaired']) $notes[]='Marca sin pareja';
        if ($day['long_pairs']) $notes[]='Par de más de 12 h';
        $monday=clone $date;
        $monday->modify('-'.((int)$date->format('N')-1).' days');
        $sheet.='<row>'.excelTextCell($date->format('d/m/Y')).excelTextCell($monday->format('d/m/Y'))
            .excelTextCell(implode(' · ',$day['marks']))
            .'<c><v>'.count($day['marks']).'</v></c>'
            .'<c s="1"><v>'.sprintf('%.15F',$day['seconds']/86400).'</v></c>'
            .excelTextCell(implode(' · ',$notes)).'</row>';
    }
    $sheet.='</sheetData></worksheet>';

    $parts=array(
        '[Content_Types].xml'=>'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels'=>'<Relationships xmlns="'.$packageRelationships.'"><Relationship Id="rId1" Type="'.$relationships.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml'=>'<workbook xmlns="'.$namespace.'" xmlns:r="'.$relationships.'"><sheets><sheet name="Detalle diario" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels'=>'<Relationships xmlns="'.$packageRelationships.'">'
            .'<Relationship Id="rId1" Type="'.$relationships.'/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="'.$relationships.'/styles" Target="styles.xml"/></Relationships>',
        'xl/worksheets/sheet1.xml'=>$sheet,
        'xl/styles.xml'=>'<styleSheet xmlns="'.$namespace.'">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="[h]:mm:ss"/></numFmts>'
            .'<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>'
    );
    return excelZip($parts);
}

// Package the small XLSX in memory with the zlib extension already used by SUIZO.
function excelZip($parts) {
    $files='';
    $directory='';
    foreach ($parts as $path=>$xml) {
        $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.$xml;
        $compressed=gzdeflate($xml);
        if ($compressed===false) throw new RuntimeException('No se pudo comprimir el Excel.');
        $offset=strlen($files);
        $size=strlen($compressed);
        $length=strlen($xml);
        $crc=crc32($xml);
        $pathLength=strlen($path);
        $files.=pack('VvvvvvVVVvv',0x04034b50,20,0,8,0,33,$crc,$size,$length,$pathLength,0).$path.$compressed;
        $directory.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,8,0,33,$crc,$size,$length,
            $pathLength,0,0,0,0,0,$offset).$path;
    }
    $count=count($parts);
    return $files.$directory.pack('VvvvvVVv',0x06054b50,0,0,$count,$count,strlen($directory),strlen($files),0);
}
