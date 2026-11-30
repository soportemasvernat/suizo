# Suizo 1.0.3: alcance confirmado

- Radio buttons: Tipo A, entrada posterior al inicio de jornada; Tipo B, salida durante la jornada o retiro anticipado.
- A: entrada prevista y entrada efectiva conocidas al solicitar. Ejemplo 07:00 a 09:00, intervalo de 120 minutos.
- A y B se guardan GENERADO, con cero consumo. Después de la firma del jefe en papel, el usuario registra la devolución; entonces quedan DEVUELTO y consumen el intervalo. No se implementa firma digital.
- B conserva regreso opcional, cálculo por duración y flujo actual.
- El tipo no puede cambiarse después de crear el permiso. Los anteriores son B.
- Se conserva la persistencia horaria actual: hora_salida y hora_llegada. Se añade únicamente tipo_permiso en suizo_permisos.
- Ticket: tipo, textos correspondientes y al pie horario actual del agente en 7px. Relación legajos.horario = horariospersonal.CODIGO. Mostrar DESCRIPCION y HORASEMA; aclarar los datos faltantes. Es información descriptiva, sin validación automática de jornada.
- La generación masiva de cupos se retiró del alcance. No se incorporan filtros Estado=0 ni permisos de SUPERUSUARIO RRHH para esa función retirada. Se conserva la creación automática actual de cupos al guardar permisos.

Fuente: requerimiento original en D:/Hospital/MDS/suizo/Suizo v_1_0_3.md y aclaraciones del usuario. Este documento consolida las aclaraciones; no modifica el original externo.
