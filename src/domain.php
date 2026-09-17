<?php
function validDate($value) {
    if (!is_string($value)) return false;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value && $value >= '1900-01-01' && $value <= '2100-12-31';
}
function inputText($data, $key, $default = '') {
    return isset($data[$key]) && is_scalar($data[$key]) ? trim((string)$data[$key]) : $default;
}
function positiveId($value) {
    return is_scalar($value) && ctype_digit((string)$value) && (int)$value > 0 && (float)$value <= PHP_INT_MAX ? (int)$value : 0;
}
function permissionData($data) {
    $agent = positiveId(isset($data['agente_id']) ? $data['agente_id'] : null);
    $date = inputText($data, 'fecha');
    $reason = inputText($data, 'motivo');
    $exit = inputText($data, 'hora_salida');
    $arrival = inputText($data, 'hora_llegada');
    if (!$agent) throw new DomainException('Seleccioná un agente de los resultados de búsqueda.');
    if (!validDate($date)) throw new DomainException('Ingresá una fecha válida.');
    if ($reason === '' || mb_strlen($reason, 'UTF-8') > 1000) throw new DomainException('El motivo es obligatorio y admite hasta 1000 caracteres.');
    $pattern = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
    if (!preg_match($pattern, $exit)) throw new DomainException('Ingresá una hora de salida válida (HH:MM).');
    if ($arrival !== '' && !preg_match($pattern, $arrival)) throw new DomainException('Ingresá una hora de llegada válida (HH:MM).');
    $minutes = 0;
    if ($arrival !== '') {
        $minutes = ((int)substr($arrival,0,2)*60+(int)substr($arrival,3,2)) - ((int)substr($exit,0,2)*60+(int)substr($exit,3,2));
        if ($minutes < 0) throw new DomainException('La llegada no puede ser anterior a la salida. Este permiso se registra dentro del mismo día.');
    }
    return array('agente_id'=>$agent, 'fecha'=>$date, 'motivo'=>$reason,
        'hora_salida'=>$exit.':00', 'hora_llegada'=>$arrival === '' ? null : $arrival.':00',
        'minutos_consumidos'=>$minutes, 'estado'=>$arrival === '' ? 'GENERADO' : 'DEVUELTO');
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
    if ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days > 366) throw new DomainException('Consultá períodos de hasta 367 días.');
    return array($from, $to);
}
