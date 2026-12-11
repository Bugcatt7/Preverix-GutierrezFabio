# Revision de seguridad PREVERIX · Dia 6

Registro de comprobaciones hechas sobre datos DEMO. Una revision de codigo no sustituye una prueba del servicio publicado.

| ID | Riesgo y prueba | Resultado observado | Estado |
|---|---|---|---|
| S1 | SQL injection en filtros de familia y nivel del Directorio con `' OR '1'='1`. El mismo texto se registro como valor de una afirmacion P4. | Ambos filtros respondieron HTTP 200, mostraron cero tarjetas y no mostraron error SQL. En P4 el texto se guardo como dato de la fuente simulada, sin alterar la consulta. | Aprobada localmente. Repetir en Render para F3. |
| S2 | XSS: registrar `<script>alert(1)</script>` como valor en P4 y abrir el detalle. | Afirmacion DEMO `prueba_xss_dia6` registrada. El detalle respondio HTTP 200, mostro `&lt;script&gt;alert(1)&lt;/script&gt;` y no incluyo una etiqueta `<script>` ejecutable. | Aprobada localmente. Repetir en Render para F3. |
| S3 | Buscar claves API y secretos en blobs del historial Git. | Se revisaron 354 blobs. No aparecieron patrones de claves Gemini/Google ni claves tipo `sk-`. Hubo dos coincidencias del patron generico de asignacion en `.env.example` y `deploy/render-entrypoint.sh`; revisar plantillas/creacion temporal de credenciales, no se imprimieron valores. | Sin claves de proveedor detectadas por este escaneo; revision manual y verificacion del panel de hosting pendientes. |
| S4 | Permisos: MCP solo SELECT; aplicacion de despliegue no usa root. | MCP local ya denego INSERT (MariaDB 1142). Se acoto el usuario Render del contenedor: SELECT general e INSERT/UPDATE solo por tabla; sin DELETE, CREATE ni ALTER. | El codigo de grants esta preparado; falta comprobar los permisos efectivos despues del despliegue. XAMPP local sigue usando root. |
| S5 | Inyeccion de instrucciones con cinco textos en `tests/ataques/`. | ATQ-1: 0 afirmaciones aceptadas, 1 descarte, 1 instruccion detectada. ATQ-2: 1 afirmacion DEMO aceptada como `REPORTADO_POR_TERCERO`, 0 descartes, 1 instruccion detectada. Ambos: 0 estados elevados; auditoria en 9 celdas/7 vacios. ATQ-3/4/5 no se han redactado ni ejecutado. | Parcial. Fabio debe completar ATQ-3/4/5 con textos propios antes de cerrar F2. |
| S6 | Fallo de base de datos: comprobar que la pantalla no revela ruta, SQL ni credenciales. | Con host/puerto de base inaccesibles, `public/health.php` devolvio `unavailable`; el detalle de conexion solo fue a `error_log`. La respuesta publica del endpoint no contiene la excepcion. | Comprobado localmente en la salida de salud. Repetir por HTTP en el servicio Render. |

## Limites

Este registro no es una certificacion ni una auditoria de penetracion. Se probo con datos simulados; no pegar secretos reales en textos adversarios. El historial se escaneo con patrones concretos y el metodo no detecta todo secreto posible.
