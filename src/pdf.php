<?php
require_once SUIZO_ROOT.'/lib/fpdf.php';

class SuizoWeeklyPdf extends FPDF {
    public $report=array();
    protected $widths=array(25,25,25,14,67,117);

    public function Error($message) {
        throw new RuntimeException('PDF: '.$message);
    }
    public function textValue($value) {
        return mb_convert_encoding((string)$value,'Windows-1252','UTF-8');
    }
    public function Header() {
        $this->SetTextColor(190,37,48);
        $this->SetFont('Helvetica','B',17);
        $this->Cell(258,9,$this->textValue('Suizo-Web · Horas realizadas'),0,1);
        $logo=SUIZO_ROOT.'/assets/hospital-logo.png';
        if (is_file($logo)) $this->Image($logo,278,11,6,6);
        $this->SetTextColor(70,70,70);
        $this->SetFont('Helvetica','',9);
        $this->Cell(273,6,$this->textValue('Hospital Delicia Concepción Masvernat · Resumen semanal'),0,1);
        $this->SetDrawColor(190,37,48);
        $this->Line(12,$this->GetY()+1,285,$this->GetY()+1);
        $this->Ln(4);
        $agent=$this->report['agent'];
        $this->MultiCell(273,4.5,$this->textValue('Agente: '.$agent['APELLIDOYNOMBRE'].' · Legajo: '.$agent['IDRELOJ'].' · DNI: '.$agent['NRODOC']));
        $this->Cell(273,5,$this->textValue('Período: '.date('d/m/Y',strtotime($this->report['from'])).' al '.date('d/m/Y',strtotime($this->report['to'])).' (inclusive)'),0,1);
        $this->MultiCell(273,4.5,$this->textValue('Consulta: '.$this->report['generated_at'].' · Usuario: '.$this->report['user_name']));
        $this->Ln(3);
        $this->SetFont('Helvetica','B',8);
        $this->SetTextColor(40,40,40);
        $this->SetFillColor(237,238,240);
        foreach(array('Desde','Hasta','Horas','Marcas','Estado','Observaciones') as $i=>$label) {
            $this->Cell($this->widths[$i],7,$this->textValue($label),0,0,'L',true);
        }
        $this->Ln();
    }
    public function Footer() {
        $this->SetY(-11);
        $this->SetFont('Helvetica','',8);
        $this->SetTextColor(100,100,100);
        $this->Cell(230,5,$this->textValue('Suizo-Web '.$this->report['version'].' · '.$this->report['generated_at']),0,0);
        $this->Cell(43,5,$this->PageNo().' / {nb}',0,0,'R');
    }
    protected function wrapLines($text,$width) {
        $lines=array();
        foreach(explode("\n",str_replace("\r",'',$text)) as $paragraph) {
            $words=preg_split('/\s+/',trim($paragraph));
            $line='';
            foreach($words as $word) {
                $candidate=$line===''?$word:$line.' '.$word;
                if($this->GetStringWidth($candidate)<=$width) {$line=$candidate;continue;}
                if($line!=='') {$lines[]=$line;$line='';}
                while($word!=='' && $this->GetStringWidth($word)>$width) {
                    $cut=1;
                    while($cut<strlen($word) && $this->GetStringWidth(substr($word,0,$cut+1))<=$width) $cut++;
                    $lines[]=substr($word,0,$cut); $word=substr($word,$cut);
                }
                $line=$word;
            }
            $lines[]=$line;
        }
        return $lines;
    }
    public function reportRow($values) {
        $this->SetFont('Helvetica','',8);
        $cells=array();$maxLines=1;
        foreach($values as $i=>$value) {
            $cells[$i]=$this->wrapLines($this->textValue($value),$this->widths[$i]-4);
            $maxLines=max($maxLines,count($cells[$i]));
        }
        $height=$maxLines*4+4;
        if($this->GetY()+$height>$this->PageBreakTrigger) {
            $this->AddPage();
            $this->SetFont('Helvetica','',8);
        }
        $x=12;$y=$this->GetY();
        $this->SetTextColor(40,40,40);
        $this->SetDrawColor(215,215,215);
        foreach($cells as $i=>$lines) {
            $this->SetXY($x+2,$y+2);
            foreach($lines as $line) {
                $this->Cell($this->widths[$i]-4,4,$line,0,2);
            }
            $this->Line($x,$y+$height,$x+$this->widths[$i],$y+$height);
            $x+=$this->widths[$i];
        }
        $this->SetXY(12,$y+$height);
    }
    public function notes($text) {
        $this->SetFont('Helvetica','',8);
        $lines=$this->wrapLines($this->textValue($text),273);
        if($this->GetY()+count($lines)*4+8>$this->PageBreakTrigger) $this->AddPage();
        $this->SetFont('Helvetica','',8);$this->SetTextColor(90,90,90);$this->Ln(6);
        $this->MultiCell(273,4,$this->textValue($text));
    }
}
function renderWeeklyPdf($report) {
    $report['version']=SUIZO_VERSION;
    $pdf=new SuizoWeeklyPdf('L','mm','A4');
    $pdf->report=$report;
    $pdf->SetMargins(12,10,12);
    $pdf->SetAutoPageBreak(true,16);
    $pdf->AliasNbPages();
    $pdf->SetTitle('Suizo-Web - Horas realizadas');
    $pdf->SetAuthor('Hospital Delicia Concepcion Masvernat');
    $pdf->AddPage();
    foreach($report['rows'] as $row) {
        $notes=array();
        if($row['semana_recortada']==='SI') $notes[]='Semana recortada al período consultado.';
        if($row['dias_incompletos']) $notes[]='Sin pareja: '.$row['dias_incompletos'];
        if($row['dias_revisar_horarios']) $notes[]='Más de 12 horas: '.$row['dias_revisar_horarios'];
        $pdf->reportRow(array(date('d/m/Y',strtotime($row['desde'])),date('d/m/Y',strtotime($row['hasta'])),
            $row['horas_semanales'],$row['cantidad_marcas'],$row['estado'],implode("\n",$notes)));
    }
    $pdf->notes('Criterio: semanas de lunes a domingo; pares 1–2, 3–4 de cada día sin distinguir I/O. Las marcas sueltas no suman horas. No se reasignan fichajes de madrugada ni se descuentan licencias automáticamente. “OK” indica pares completos, no cumplimiento de la carga horaria. Se incluyen todos los fichajes existentes, aunque hayan sido estimados.'."\n".
        'Este PDF reproduce la consulta indicada. Los cambios posteriores en la base no están incluidos.');
    return $pdf->Output('S');
}
