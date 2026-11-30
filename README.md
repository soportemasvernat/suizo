# Suizo-Web 1.0.3

Compatible con PHP 5.4.45 y MySQL 5.5. Destino acordado: Debian 7, /var/www/suizo.
Esta entrega reemplaza al paquete 1.0.0, que requeria PHP moderno.
Instrucciones paso a paso: DESPLIEGUE.md.

## Desarrollo local
http://localhost:9191/suizo/ — XAMPP permanece sin cambios.
Configuracion: C:/xampp/config_suizo/config.php, fuera de htdocs.
No usar scripts de pruebas sobre la base del hospital.

## Produccion
Aplicacion: /var/www/suizo.
Configuracion privada: /etc/suizo/config.php.
Puede sobreescribirse con SUIZO_CONFIG desde el entorno del servidor.
El paquete no contiene contrasenas ni param.ini local: crear param.ini desde param.ini.example.
Ejecutar database/verificar-entorno.php por CLI para revisar extensiones y archivos sin consultar la base.

## Funciones
- Login con la clave MD5 existente, HABILITA=1 y CADUCA valida, igual o posterior al dia del ingreso.
- CADUCA vacia, invalida o vencida: rechazar y explicar despues de validar la clave.
- Sesion de una hora de inactividad; revalidacion de usuario por peticion.
- Permisos personales por agente, buscado por DNI completo o apellido.
- Fecha/hora iniciales del servidor en America/Argentina/Buenos_Aires.
- Al generar, el regreso previsto es opcional: se puede ingresar una hora o una duracion en horas y minutos para calcularla desde la salida. El permiso siempre queda GENERADO y no consume cupo. Registrar devolucion es una accion posterior explicita que confirma la llegada real, cambia a DEVUELTO y registra el consumo.
- Consumo por minutos dentro del mismo dia. No se infiere llegada al dia siguiente.
- Cupo unico por agente/anio/mes: 180 minutos iniciales; los permisos GENERADO no consumen, aunque tengan regreso previsto.
- Exceso de cupo advertido sin bloqueo.
- Edicion de fecha/agente recalcula ambos cupos; bajas logicas conservan registro y auditoria.
- Cambios transaccionales con version del permiso para detectar ediciones concurrentes.
- Auditoria JSON consultable, almacenada en LONGTEXT para MySQL 5.5.
- Listado filtrable y paginado, ticket de 80 mm con el logo del hospital.
- Consulta semanal: pares 1-2, 3-4 por dia, sin distinguir I/O. No modifica logreloj.
- Impares: FALTA UN FICHAJE DE I/O; tramos >12h y semanas vacias se senalan.
- No se descuentan licencias ni feriados automaticamente; OK no acredita cumplimiento de 35h.
- Periodos de hasta 367 dias. Fichajes estimados existentes cuentan igual que los demas.

## Modulos
Editar param.ini: 1 habilita, 0 bloquea.
horas_tramites controla pantalla, escrituras, saldo y ticket.
horas_realizadas controla consulta y PDF.
auditoria controla historial.
Se ocultan enlaces y se bloquean rutas directas. Las claves ausentes o invalidas deshabilitan.
Login e Inicio permanecen disponibles.

## PDF y ticket
El boton Descargar PDF exporta exactamente los resultados de la consulta guardados en sesion.
Cada copia vence a los 30 minutos; ultimas 5 copias por sesion.
PDF A4 horizontal con cabecera, logo, paginas, estados y observaciones.
FPDF 1.86 incluido en lib/; sin Composer, Dompdf, vendor compartido ni cache de fuentes.
Soporta caracteres latinos occidentales (incluidos acentos y enie); otros caracteres pueden sustituirse.
Logo institucional recibido: 16 x 16 px, por eso se muestra pequeno.
Ticketera instalada en la laptop: elegirla en el dialogo, papel 80 mm, escala 100%, sin encabezados/pies.
No hay impresion silenciosa ni envio directo ESC/POS.

## Base de datos
database/001_suizo.sql crea tablas sin alterar usuarios, legajos o logreloj.
Si ya existen en bdhospital, no volver a poblar suizo_cupos.
El usuario SQL necesita SELECT en tablas existentes, SELECT/INSERT/UPDATE en tablas suizo y CREATE TEMPORARY TABLES.
No hay migraciones nuevas de base en 1.0.1.

## Proteccion
CSRF, consultas preparadas, escape de texto, cookies HttpOnly y regeneracion de sesion.
Tokens seguros mediante /dev/urandom o OpenSSL; no se usa rand ni mt_rand.
Comparacion de hashes sin salida anticipada por contenido.
Limite de intentos en el directorio privado login_attempts.
PHP 5.4 no cuenta con session.use_strict_mode de las versiones modernas.
Reglas .htaccess compatibles con Apache 2.2 y 2.4.
Configurar HTTPS en el sitio; no enviar credenciales de conexion por el chat.

## Validacion
Sintaxis comprobada con PHP 5.4.45 aislado en los archivos de aplicacion y FPDF.
No se ejecutaron nuevas pruebas funcionales ni consultas contra la base del hospital.
El recorrido funcional, PDF e impresion siguen a cargo del usuario.

## Version 1.0.3
- Tipo A: entrada posterior al inicio de jornada; exige entrada prevista y efectiva.
- Tipo B: salida durante jornada o retiro anticipado; conserva el flujo anterior.
- Ambos se crean GENERADO, sin consumo. Tras la firma del jefe, Registrar devolución cambia a DEVUELTO y consume el intervalo.
- El tipo es inmutable; los permisos anteriores quedan como Tipo B.
- Ticket con tipo y horario actual: legajos.horario -> horariospersonal.CODIGO, DESCRIPCION y HORASEMA. Pie de 7px; aviso cuando faltan datos.
- No incluye generación masiva de cupos ni permisos de grupo asociados a esa función.
- Antes de instalar el código ejecutar una vez database/002_tipo_permiso.sql con respaldo previo. En instalaciones nuevas ejecutar 001 y después 002.
- No ejecutar nuevamente 002 si la columna tipo_permiso ya existe. La migración no cambia cupos, estados ni consumos.
- Pruebas sin conexión a base: php tests/permissions.php.
