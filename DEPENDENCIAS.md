# Dependencias de Suizo-Web 1.0.1

FPDF 1.86 (2023-06-25), compatible con PHP 5.3 o superior.
Fuente oficial: https://www.fpdf.org/en/download.php
Documentacion: https://www.fpdf.org/en/doc/index.php
Archivos incluidos: lib/fpdf.php, lib/font/ y lib/LICENSE-FPDF.txt.
Se conserva el codigo original de la biblioteca.

Dompdf y el vendor de la entrega 1.0.0 ya no se usan ni se incluyen en el paquete para PHP 5.4.
El codigo propio del informe esta en src/pdf.php.
Requiere mbstring para conversion de texto y zlib para el PDF/logo PNG.
No necesita acceso a Internet durante la generacion ni archivos de cache.
