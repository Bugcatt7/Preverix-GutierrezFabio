# Workflow local de auditoría PREVERIX

El archivo `flujo_auditoria.json` define los cinco nodos requeridos para el Día 5:

1. **Disparador manual** inicia la demostración.
2. **HTTP Request - Consultar auditoría local** obtiene el JSON del auditor.
3. **IF - ¿Hay vacíos?** evalúa si `vacios.length > 0`.
4. **HTTP Request - Resumen Gemini** recibe solo el JSON de auditoría y redacta un resumen de cinco líneas.
5. **HTTP Request - Guardar reporte** envía el resultado al endpoint local autenticado. Si el IF no detecta vacíos, omite Gemini y guarda la advertencia de cierre del auditor.

El flujo no envía correos ni mensajes. `api/informe.php` exige Bearer local, solo acepta `expediente_id` y `contenido`, limita el texto a 1000 caracteres y responde HTTP 201 al guardar.

## Configuración del proyecto

1. Inicia PREVERIX en `127.0.0.1:8000` (`php -S 127.0.0.1:8000 -t public`).
2. Aplica `database/day5-migration.sql` una vez en la base local.
3. Configura un token aleatorio de al menos 32 caracteres como `n8n_token` en `app/config.php`. Ese archivo está excluido de Git.
4. En n8n local, asigna Header Auth `Authorization: Bearer <token>` a los dos nodos que llaman a PREVERIX y Header Auth `x-goog-api-key: <API key>` al nodo Gemini.
5. En n8n, abre **PREVERIX · Auditoría R01 (Día 5 listo v5)**. Las otras variantes visibles son borradores de las iteraciones anteriores.

El archivo exportado omite los bloques de credenciales por completo, como pide la guía. La copia local v5 ya tiene las dos credenciales enlazadas; al importar el JSON en otra instancia, vuelve a seleccionarlas en los tres nodos HTTP.

## Comprobación local

La instancia local es n8n 2.50.8 en `http://127.0.0.1:5678`; no necesita cuenta n8n Cloud. La versión v5 tiene exactamente cinco nodos y quedó ejecutada con éxito el 2026-12-10: el resumen se guardó como el tercer registro de `REPORTE_AUTOMATIZADO` (392 caracteres). El workflow de la guía se demuestra con la ejecución manual y el resultado verde de cada nodo.

Para iniciar n8n desde PowerShell:

```powershell
$env:N8N_HOST='127.0.0.1'
$env:N8N_LISTEN_ADDRESS='127.0.0.1'
$env:N8N_PORT='5678'
$env:N8N_PROTOCOL='http'
$env:N8N_SECURE_COOKIE='false'
& node "$env:LOCALAPPDATA\preverix-n8n\node_modules\n8n\bin\n8n" start
```
