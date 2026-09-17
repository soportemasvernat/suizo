<?php
// Compatibilidad con PHP 5.4: no usar aleatoriedad predecible para sesiones/CSRF.
function suizoRandomBytes($length) {
    $length=(int)$length;
    if ($length<1 || $length>1024) throw new InvalidArgumentException('Longitud aleatoria inválida.');
    if (is_readable('/dev/urandom')) {
        $handle=@fopen('/dev/urandom','rb');
        if ($handle) {
            $bytes='';
            while (strlen($bytes)<$length) {
                $part=fread($handle,$length-strlen($bytes));
                if ($part===false || $part==='') break;
                $bytes.=$part;
            }
            fclose($handle);
            if (strlen($bytes)===$length) return $bytes;
        }
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        $strong=false;
        $bytes=openssl_random_pseudo_bytes($length,$strong);
        if ($strong && is_string($bytes) && strlen($bytes)===$length) return $bytes;
    }
    throw new RuntimeException('No se pudo generar un token seguro. Consultá al administrador.');
}
function suizoHashEquals($known,$provided) {
    if (!is_string($known) || !is_string($provided) || strlen($known)!==strlen($provided)) return false;
    $difference=0; $length=strlen($known);
    for ($i=0;$i<$length;$i++) $difference|=ord($known[$i])^ord($provided[$i]);
    return $difference===0;
}
