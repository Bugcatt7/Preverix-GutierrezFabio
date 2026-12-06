# ADR-002: historial de afirmaciones sin sobrescritura

- **Estado:** Aceptado
- **Contexto:** Una corrección no debe borrar el valor, la fuente ni las fechas que antes se usaron para orientar al proveedor. INV-6 exige conservar versiones y hacer visible cuál pasó a histórico.
- **Decisión:** Guardar cada corrección como una fila nueva de `AFIRMACION` con misma clave lógica, `version` incremental, `sustituye_a_id` apuntando a la versión anterior y `estado_version` `ACTUAL` o `REEMPLAZADA`. En una transacción, insertar la nueva y marcar la anterior como reemplazada; sus campos factuales permanecen inmutables. `estado_vigencia` se conserva separado y describe la vigencia factual (`VIGENTE_CON_EVIDENCIA`, `VIGENCIA_PENDIENTE` o `HISTORICO`).
- **Alternativas descartadas:** (1) actualizar el valor de la fila existente, que elimina la historia; (2) guardar un texto libre de cambios en una bitácora, que dificulta consultar valores por fecha y vincular cada valor a su fuente.
- **Consecuencias:** Directorio y reportes deben distinguir versión actual e histórica. El servicio de escritura necesita transacción y control de concurrencia; se agrega una fila por corrección y se conserva su fuente. Las fechas de vigencia no se confunden con el estado histórico de versión.
