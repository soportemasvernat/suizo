# Actualización a Suizo-Web 1.0.3

Conservar respaldo de código y base. Antes de habilitar el código nuevo, ejecutar una sola vez database/002_tipo_permiso.sql sobre bdhospital. Añade tipo_permiso con valor B para los registros existentes y no cambia cupos, consumos ni estados. Si la columna ya existe, no repetir el script.

En una base nueva ejecutar primero database/001_suizo.sql y después 002_tipo_permiso.sql. El usuario SQL necesita SELECT en horariospersonal y legajos.horario. Confirmar la relación legajos.horario = horariospersonal.CODIGO y los campos DESCRIPCION y HORASEMA.

Verificar con datos autorizados: A de 07:00 a 09:00 queda GENERADO con cero consumo; después de firma y devolución consume 120 minutos. Probar B con regreso opcional/duración, edición, baja y ticket con y sin horario. El tipo no admite cambios. La firma sigue siendo en papel.

La generación masiva de cupos no forma parte de esta versión. No se ejecutaron migraciones ni pruebas sobre la base del hospital desde el desarrollo.

Las siguientes instrucciones históricas describen el entorno de despliegue:

# Instalacion de Suizo-Web 1.0.1 en Debian 7

Destino: /var/www/suizo. PHP 5.4.45. Transferencia mediante WinSCP o SSH.
Nada de este archivo se ejecuta automaticamente. No se modifico el servidor desde el desarrollo.

## 1. Copiar la aplicacion
Usar suizo-web-1.0.1-php54.zip. NO usar el ZIP 1.0.0.
Descomprimir el contenido del ZIP dentro de /var/www/suizo; index.php debe quedar directamente en esa carpeta.
El paquete incluye lib/fpdf.php, fuentes y licencia. No necesita vendor ni Composer.
Si hay una instalacion anterior, respaldarla y conservar su param.ini antes de reemplazar codigo.

## 2. Configuracion de modulos
Primera instalacion:
cp /var/www/suizo/param.ini.example /var/www/suizo/param.ini
Ajustar 1/0 segun los modulos que se quieran habilitar.

## 3. Configuracion privada
mkdir -p /etc/suizo/login_attempts
Copiar database/config.example.php a /etc/suizo/config.php y completar host, puerto, base, usuario y contrasena.
Puede copiarse de manera privada la configuracion ya usada localmente; no incluirla en Git.
El valor host se debe revisar segun la conectividad del servidor Debian hacia MySQL.

Para Apache ejecutandose como www-data (verificar el usuario real antes):
chown root:www-data /etc/suizo /etc/suizo/config.php
chmod 750 /etc/suizo
chmod 640 /etc/suizo/config.php
chown www-data:www-data /etc/suizo/login_attempts
chmod 750 /etc/suizo/login_attempts

El codigo y lib/ requieren lectura para Apache; solo login_attempts requiere escritura.
Esta version ya no usa pdf-cache.
SUIZO_CONFIG permite usar otra ruta privada si fuera necesario.

## 4. Revisar entorno sin tocar datos
php /var/www/suizo/database/verificar-entorno.php
php -l /etc/suizo/config.php
Se requieren pdo_mysql, mbstring, json, session y zlib; OpenSSL o /dev/urandom para tokens.
Las reglas .htaccess contemplan Apache 2.2 y 2.4. El sitio debe permitir esas reglas (AllowOverride).
Asegurar que src/, lib/, database/, .git/ y archivos .ini/.txt no sean accesibles por HTTP.
El chequeo CLI no prueba configuracion de Apache, conectividad ni contrasenas.

## 5. Base de datos
La instalacion actual informada ya tiene las tablas suizo.
Si se usa la misma base, NO ejecutar nuevamente el INSERT masivo de cupos.
Para otra base nueva, revisar y ejecutar database/001_suizo.sql.
1.0.1 no requiere cambios de esquema respecto de 1.0.0.

## 6. Abrir y revisar
Si /var/www es la raiz publica del sitio: http://SERVIDOR/suizo/ (usar HTTPS cuando este configurado).
Probar login, generacion, devolucion/cupo, auditoria, PDF y ticket con datos autorizados.
No apuntar los antiguos scripts de pruebas a produccion.

## Versiones y recuperacion
VERSION y pie de pagina: 1.0.1. Git: etiqueta v1.0.1.
Conservar ZIP y archivo SHA256. No reemplazar etiquetas ni paquetes anteriores.
El ZIP 1.0.0 no es compatible con este servidor y no sirve para recuperar esta instalacion.
Futuros cambios de base se entregaran en scripts nuevos numerados, con respaldo previo.
Recuperar codigo no revierte datos ni cambios de esquema.
