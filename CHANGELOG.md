## 1.0.3
- Tipos A/B; tipo inmutable y permisos anteriores como B.
- Entrada prevista/efectiva para A, con consumo únicamente al devolver.
- Ticket con tipo, descripción de horario y horas semanales; aviso por datos faltantes.
- Migración 002_tipo_permiso.sql requerida antes del código.
- Generación masiva de cupos fuera de alcance.

# Cambios de Suizo-Web

## 1.0.2 — 2026-09-18
- Regreso previsto opcional al generar: hora manual o calculada desde una duracion en horas y minutos.
- Toda alta conserva GENERADO, con consumo cero.
- Registrar devolucion es una accion posterior explicita: confirma llegada real, pasa a DEVUELTO y actualiza consumo.
- La misma columna hora_llegada representa regreso previsto en GENERADO y llegada real en DEVUELTO; la auditoria conserva los cambios.
- Sin cambios de esquema; no se modifican automaticamente permisos existentes.

## 1.0.1 — 2026-09-17
Adaptacion para PHP 5.4.45 y Debian 7; destino /var/www/suizo.
- Reemplazo de DateTimeImmutable por DateTime.
- Tokens seguros y comparacion de hashes compatibles con PHP 5.4.
- Retiro de finally, Throwable y dirname con segundo argumento.
- PDF mediante FPDF 1.86 incluido, sin Dompdf ni dependencias compartidas.
- Logo, cabecera, estados y paginacion conservados en el informe.
- Reglas .htaccess compatibles con Apache 2.2 y 2.4.
- Ruta privada Linux: /etc/suizo/config.php.
- Sin cambios de esquema de base.
- Sintaxis revisada con PHP 5.4.45; validacion funcional a cargo del usuario.

## 1.0.0 — 2026-09-17
Primera version local: login, permisos, cupos, auditoria, ticket, consulta semanal, PDF y param.ini.
Requeria PHP moderno. NO instalar ese paquete en Debian 7 / PHP 5.4.
