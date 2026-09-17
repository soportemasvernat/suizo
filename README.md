# Suizo-Web

Aplicación PHP 7.2+ y MySQL 5.5+, sin Composer ni dependencias remotas.
URL local: http://localhost:9191/suizo/ (puerto 80 atendido por IIS).

## Puesta en marcha

1. Completar solamente la contraseña de conexión en C:/xampp/config_suizo/config.php.
   Es un archivo privado, fuera de htdocs. Nunca compartirlo ni moverlo a la carpeta pública.
2. Ejecutar database/001_suizo.sql desde DBeaver como SCRIPT (Alt+X) en bdhospital.
   Crea suizo_cupos, suizo_permisos y suizo_auditoria. No cambia tablas existentes.
   Los campos FK corresponden a legajos.IDRELOJ y usuarios.CODUSUARIO.
3. Abrir la URL e ingresar con NOMBRE y contraseña de usuarios.
4. Probar primero con datos de prueba autorizados. No se aplicó el esquema ni se hicieron escrituras en 192.168.101.24 durante el desarrollo.

El usuario SQL necesita SELECT en legajos/usuarios/logreloj, SELECT/INSERT/UPDATE en las tablas suizo y CREATE TEMPORARY TABLES para el resumen semanal.
La ejecución del instalador requiere los permisos DDL correspondientes.
El usuario de Apache debe poder escribir C:/xampp/config_suizo/login_attempts para limitar intentos.
SUIZO_CONFIG permite indicar otro archivo privado de configuración desde el entorno del servidor.

## Funciones

- Login mediante MD5 existente (no modifica claves): HABILITA=1 y CADUCA válida, no vencida.
  La fecha de hoy es válida; nula, vacía o 0000-00-00 deniega con explicación tras validar contraseña.
- Sesión de una hora de inactividad. Cada petición autenticada revalida la cuenta.
- Búsqueda de agente por DNI completo o parte del apellido; fecha/hora predeterminadas del servidor argentino.
- Generación sin llegada. Guardar llegada real cambia a DEVUELTO.
- Intervalos dentro del mismo día, precisión de minutos; no adivina regreso al día siguiente.
- Cupo único por agente/año/mes: 180 minutos iniciales. Consumo al devolver.
  Permisos abiertos no consumen minutos todavía y se muestran como pendientes.
  Exceso advertido sin bloquear. Sin interfaz de modificación del cupo en esta versión.
- Alta/edición/devolución/baja en transacción. Bloqueo de cupos y versión de permiso para evitar pisar cambios concurrentes.
- Edición de fecha o agente recalcula ambos cupos. Baja lógica recalcula sin destruir el registro.
- Auditoría consultable: acción, usuario, instante y JSON antes/después/cupos en LONGTEXT (compatible con MySQL 5.5).
- Listado con filtros de fechas/estado/agente, 25 por página y filtro inmediato de registros visibles.
- Ticket guardado, reimpresión y vista previa de 80 mm con el logo del hospital. Dos firmas. Imprimir desde el diálogo del navegador con papel de 80 mm, escala 100% y sin encabezados/pies.
- Consulta semanal ejecuta database/horas_semanales.sql en una única conexión con parámetros preparados; no genera ni modifica fichajes.
  Pares 1-2,3-4 por día, sin distinguir I/O. Marca impar = FALTA UN FICHAJE DE I/O.
  Semanas vacías y tramos >12h señalados; semanas parciales identificadas.
  Sin inferir licencias, feriados, jornadas que cruzan medianoche ni cumplimiento de 35h. Período máximo de 367 días.
  Fichajes estimados existentes cuentan igual que otros: la tabla actual no los distingue.
- Icono suministrado suizo.ico.

## Protección

Consultas preparadas, escape HTML, CSRF en escrituras/logout/login, cookies HttpOnly, regeneración de sesión,
limitación de intentos por usuario/IP en archivos privados (5 cada 5 minutos), no exponer contraseñas ni errores SQL al navegador.
src/ y database/ denegados por .htaccess. .txt, .md, .sql y otros archivos internos bloqueados en raíz.
El archivo de lógica contiene información de usuarios y no debe servirse por HTTP.
No usar datos reales en pruebas automatizadas. No hay modo demostración ni autenticación alternativa en la aplicación.

## Verificación

Los tests de tests/ quedan fuera del directorio público, en C:/temp/suizo-tests.
Se documentan resultados finales en VALIDACION.md.


## Modulos (param.ini)
Archivo en la raiz del proyecto. En [modulos], usar 1 para habilitar y 0 para deshabilitar:
- horas_tramites: pantalla, altas/ediciones/bajas, cupos y ticket.
- horas_realizadas: consulta semanal y descarga PDF.
- auditoria: historial.
Se ocultan los enlaces y se deniegan las rutas directas. La busqueda de agentes solo esta disponible si al menos un modulo de horas esta habilitado.
Los cambios se aplican al recargar; no requiere reiniciar Apache. Clave ausente, distinta de 1, archivo ausente o invalido: modulo deshabilitado.
El login e Inicio siguen disponibles. El archivo .ini no es accesible por HTTP.

## Exportacion PDF
Despues de consultar horas aparece Descargar PDF. A4 horizontal con agente, periodo, semanas, estados y dias a revisar.
Exporta una copia en sesion de los mismos resultados mostrados; no vuelve a consultar ni acepta filas desde el navegador.
Cada copia vence a los 30 minutos; se conservan las ultimas 5 consultas por sesion. La descarga requiere login y modulo habilitado.
Usa Dompdf ya instalado en C:/xampp/htdocs/vendor; tambien admite suizo/vendor/autoload.php si se despliega con dependencias propias.
No se modificaron las dependencias compartidas. Si se mueve el proyecto a otra maquina, incluir Dompdf y sus dependencias compatibles con PHP.
Cache temporal privado: C:/xampp/config_suizo/pdf-cache (requiere escritura para Apache).
La prueba funcional de PDF e impresion queda a cargo del usuario.

## Ticketera en laptop
La impresora debe estar instalada en el sistema operativo de la laptop y aparecer en el dialogo de impresion del navegador.
Seleccionar papel 80 mm, escala 100%, sin encabezados/pies. No hace falta conectar la ticketera al servidor.
La aplicacion abre el dialogo; no imprime silenciosamente ni envia comandos ESC/POS.

## Identidad del hospital
favicon.ico se usa como icono del navegador; assets/hospital-logo.png es su copia compatible con PDF.
El logo aparece en el acceso, lateral, pie, ticket y PDF. La bandera suiza permanece como identidad de Suizo-Web.
El archivo recibido tiene 16 x 16 px; se muestra pequeno. Para impresiones de mayor tamaño, reemplazar el PNG por una imagen institucional de mayor resolución manteniendo la misma ruta.
