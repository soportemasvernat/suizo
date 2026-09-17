# Despliegue de Suizo-Web 1.0.0

Destino indicado: mismo servidor de Arandanos. Direccion, ruta y metodo de transferencia pendientes de confirmar.
Esta version NO fue desplegada por el asistente.

## Requisitos
- PHP 7.2 o superior compatible con las dependencias incluidas: PDO MySQL, mbstring y DOM; GD recomendado.
- MySQL 5.5 o superior.
- Apache 2.4 con AllowOverride que respete .htaccess. Si usa otro servidor, replicar sus restricciones.
- Verificar la version PHP del servidor de Arandanos: que Arandanos funcione no garantiza que Suizo-Web sea compatible.
- HTTPS en el sitio de produccion para proteger las credenciales de acceso.

## Paquete e instalacion
1. Respaldar el codigo/configuracion existentes y la base antes de aplicar cambios.
2. Descomprimir suizo-web-1.0.0.zip en una carpeta independiente, sin sobrescribir Arandanos.
3. El paquete incluye vendor con las versiones PDF utilizadas. No depende del vendor de Arandanos.
4. Crear param.ini desde param.ini.example. En actualizaciones, conservar el param.ini del servidor.
5. Copiar database/config.example.php fuera de la raiz publica, completar los valores y apuntar
   la variable de entorno del servidor SUIZO_CONFIG a ese archivo.
   La ruta predeterminada es dos niveles por encima de la carpeta de Suizo-Web + /config_suizo/config.php.
   No asumir esa ruta sin verificar que quede fuera del directorio publico.
6. Otorgar al proceso PHP escritura en las carpetas privadas login_attempts y pdf-cache al lado del archivo de configuracion.
7. Si las tablas ya fueron creadas en la MISMA bdhospital, no volver a poblar cupos.
   Para una instalacion nueva, ejecutar database/001_suizo.sql en la base correspondiente.
8. Verificar que .git/, src/, database/ y los .ini/.txt/.md no sean accesibles por HTTP.
9. Abrir el sistema y revisar login, permisos, devolucion/cupo, auditoria, PDF y ticket con datos autorizados.

La puesta en marcha no crea usuarios ni altera contrasenas. Los permisos SQL estan detallados en README.md.
No cambiar la configuracion de los scripts de pruebas para apuntarlos a produccion.
La impresion termica se realiza desde el navegador de la laptop que tenga instalada la impresora.

## Versionado
- VERSION identifica la entrega y se muestra en el pie.
- Git guarda el codigo. Etiqueta v1.0.0 para esta entrega; no mover ni reutilizar etiquetas publicadas.
- CHANGELOG.md resume los cambios.
- 1.0.1: correcciones; 1.1.0: funciones compatibles; 2.0.0: cambios incompatibles.
- Las credenciales, param.ini local, datos, ejemplos personales y archivos temporales no se versionan.
- vendor se incluye en el paquete de publicacion; sus versiones estan en DEPENDENCIAS.md y sus metadatos.
- Conservar cada ZIP y su archivo SHA256. No editar un ZIP publicado.
- El repositorio Git local requiere una copia de respaldo o un remoto privado; aun no se configuro un remoto.

## Cambios de base y regreso a una version anterior
Agregar scripts numerados nuevos (002_..., 003_...), sin modificar migraciones ya aplicadas.
Registrar que scripts se aplicaron en cada servidor. Actualmente el SQL inicial no cuenta con ejecutor automatico de migraciones.
Para recuperar codigo anterior, usar el paquete anterior, conservando configuracion local.
Volver al codigo no revierte datos ni cambios de esquema: evaluar compatibilidad y respaldo antes de restaurar una base.

## Validacion disponible
PHP y JavaScript fueron revisados durante el desarrollo. Hubo pruebas aisladas de reglas y persistencia.
PDF, impresion y recorrido funcional final quedaron a cargo del usuario; no se declaran aprobados automaticamente.
