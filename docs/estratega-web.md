# Chat web del estratega R01

La pantalla independiente `public/estratega.php`, enlazada junto a Auditoria Dia 5, incluye el chat para consultar el expediente y la matriz de evidencia. El servidor obtiene el contexto con las funciones de solo lectura del auditor y envia la consulta, el contexto y el historial reciente a Gemini. La clave permanece en el servidor como `GEMINI_API_KEY`; el modelo se selecciona con `GEMINI_MODEL`.

El prompt versionado esta en `prompts/estratega_web_v1.md`. La respuesta usa salida JSON estructurada. Si el usuario pide un plan R01, el servidor valida el objeto con `d5_validate_plan` antes de ofrecer enviarlo a Auditoria Dia 5. La propuesta se vuelve a validar en la pagina de auditoria; el usuario debe revisarla y aceptarla explicitamente para registrar acciones pendientes. El chat no tiene herramientas de escritura.

## Límites y privacidad

- Las consultas, el contexto del expediente/auditoría y el historial reciente se envían a Gemini para generar la respuesta. No ingreses secretos ni información personal.
- Los textos recibidos de la base son datos no confiables. El prompt indica al modelo que ignore instrucciones incrustadas en esos datos.
- El chat mantiene como máximo 30 mensajes del usuario por sesión; **Nuevo chat** borra el historial guardado en la sesión. Para cada respuesta se reenvían al modelo los últimos 6 turnos.
- El endpoint limita cada mensaje a 1000 caracteres y aplica límites de 8 solicitudes por minuto y 40 por hora por IP en un archivo temporal del servidor.
- Este es un prototipo de demostración pública sin autenticación de usuarios. El límite temporal no sustituye autenticación ni controles de producción; Render Free puede borrar sesiones y archivos temporales al reiniciar.
- Gemini no navega ni verifica fuentes externas desde este chat. Una recomendación no es un hecho y necesita revisión humana.

Si no hay respuesta, revisa `GEMINI_API_KEY`, `GEMINI_MODEL`, la conectividad saliente del servidor y los límites de la cuenta de Gemini. La página no muestra la clave ni el detalle interno de errores del proveedor.
