# Cambios de Suizo-Web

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
