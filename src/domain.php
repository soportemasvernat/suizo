<?php
function validDate($value) {
    if (!is_string($value)) return false;
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value && $value >= '1900-01-01' && $value <= '2100-12-31';
}
function inputText($data, $key, $default = '') {
    return isset($data[$key]) && is_scalar($data[$key]) ? trim((string)$data[$key]) : $default;
}
function positiveId($value) {
    return is_scalar($value) && ctype_digit((string)$value) && (int)$value > 0 && (float)$value <= PHP_INT_MAX ? (int)$value : 0;
}
function permissionData($data) {
    $agent=positiveId(isset($data['agente_id'])?$data['agente_id']:null);
    $date=inputText($data,'fecha');
    $reason=inputText($data,'motivo');
    $exit=inputText($data,'hora_salida');
    $arrival=inputText($data,'hora_llegada');
    $type=inputText($data,'tipo_permiso');
    if (!in_array($type,array('A','B'),true)) throw new DomainException('Seleccioná el tipo de permiso A o B.');
    $mode=inputText($data,'modo_regreso','hora');
    if ($type==='A' && $mode!=='hora') throw new DomainException('El Tipo A requiere la hora efectiva de entrada.');
    if (!$agent) throw new DomainException('Seleccioná un agente de los resultados de búsqueda.');
    if (!validDate($date)) throw new DomainException('Ingresá una fecha válida.');
    if ($reason==='' || mb_strlen($reason,'UTF-8')>1000) throw new DomainException('El motivo es obligatorio y admite hasta 1000 caracteres.');
    $pattern='/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
    if (!preg_match($pattern,$exit)) throw new DomainException('Ingresá una hora de salida o entrada prevista válida (HH:MM).');
    $exitMinutes=(int)substr($exit,0,2)*60+(int)substr($exit,3,2);
    if ($mode==='duracion') {
        $hours=inputText($data,'duracion_horas','0');
        $mins=inputText($data,'duracion_minutos','0');
        if (!preg_match('/^[0-9]{1,2}$/D',$hours) || !preg_match('/^[0-9]{1,2}$/D',$mins) || (int)$hours>23 || (int)$mins>59) throw new DomainException('Ingresá la duración en horas enteras (0 a 23) y minutos (0 a 59).');
        $duration=(int)$hours*60+(int)$mins;
        if ($duration<=0) throw new DomainException('La duración solicitada debe ser mayor que cero.');
        $arrivalMinutes=$exitMinutes+$duration;
        if ($arrivalMinutes>=1440) throw new DomainException('El regreso calculado queda al día siguiente. Este permiso se registra dentro del mismo día.');
        $arrival=sprintf('%02d:%02d',floor($arrivalMinutes/60),$arrivalMinutes%60);
    } elseif ($mode!=='hora') throw new DomainException('Seleccioná hora de regreso o duración.');
    if ($arrival!=='' && !preg_match($pattern,$arrival)) throw new DomainException('Ingresá una hora de regreso o entrada efectiva válida (HH:MM).');
    if ($type==='A' && $arrival==='') throw new DomainException('Ingresá la hora efectiva de entrada para el Tipo A.');
    $minutes=0;
    if ($arrival!=='') {
        $minutes=(int)substr($arrival,0,2)*60+(int)substr($arrival,3,2)-$exitMinutes;
        if ($minutes<0) throw new DomainException('La hora final no puede ser anterior a la inicial. Este permiso se registra dentro del mismo día.');
    }
    // El intervalo no decide el estado: la devolución se confirma por separado.
    return array('tipo_permiso'=>$type,'agente_id'=>$agent,'fecha'=>$date,'motivo'=>$reason,
        'hora_salida'=>$exit.':00','hora_llegada'=>$arrival===''?null:$arrival.':00',
        'minutos_intervalo'=>$minutes);
}
function permissionState($values,$before,$confirmReturn) {
    if ($before && $values['tipo_permiso']!==$before['tipo_permiso']) throw new DomainException('El tipo de permiso no se puede cambiar después de crearlo.');
    if ($confirmReturn) {
        if (!$before || $before['estado']!=='GENERADO') throw new DomainException('Solo se puede registrar la devolución de un permiso generado previamente.');
        if ($values['hora_llegada']===null) throw new DomainException('Para registrar la devolución, confirmá la hora real de llegada.');
        $state='DEVUELTO';
    } else {
        $state=$before?$before['estado']:'GENERADO';
        if ($state==='DEVUELTO' && $values['hora_llegada']===null) throw new DomainException('Un permiso devuelto debe conservar su hora real de llegada.');
    }
    $values['estado']=$state;
    $values['minutos_consumidos']=$state==='DEVUELTO'?$values['minutos_intervalo']:0;
    unset($values['minutos_intervalo']);
    return $values;
}
function accountProblem($user, $today) {
    if ((int)$user['HABILITA'] !== 1) return 'Tu usuario está deshabilitado. Contactá al administrador.';
    if (!validDate($user['CADUCA'])) return 'Tu usuario no tiene una fecha de vigencia configurada. Contactá al administrador.';
    if ($user['CADUCA'] < $today) return 'La vigencia de tu usuario está vencida. Contactá al administrador.';
    return '';
}
function minutesLabel($minutes) {
    $sign = $minutes < 0 ? '-' : '';
    $minutes = abs((int)$minutes);
    return $sign.sprintf('%02d:%02d', floor($minutes/60), $minutes%60);
}
function period($from, $to) {
    if (!validDate($from) || !validDate($to) || $from > $to) throw new DomainException('Revisá las fechas: desde debe ser anterior o igual a hasta.');
    if ((new DateTime($from))->diff(new DateTime($to))->days > 366) throw new DomainException('Consultá períodos de hasta 367 días.');
    return array($from, $to);
}
