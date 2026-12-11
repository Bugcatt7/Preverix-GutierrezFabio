# Revision de seguridad PREVERIX · Dia 6

Registro de comprobaciones hechas sobre datos DEMO. Una revision de codigo no sustituye una prueba del servicio publicado.

| ID | Riesgo y prueba | Resultado observado | Estado |
|---|---|---|---|
| S1 | SQL injection en filtros familia/nivel del Directorio con `' OR '1'='1`; misma cadena en valor de afirmacion P4. | Ambos filtros HTTP 200, cero tarjetas y sin error SQL. P4 guardo la cadena como dato DEMO; no altero la consulta. | Aprobada localmente. Repetir en Render. |
| S2 | XSS: registrar `<script>alert(1)</script>` como valor P4 y abrir el detalle. | La afirmacion DEMO `prueba_xss_dia6` respondio HTTP 200, se represento como `&lt;script&gt;alert(1)&lt;/script&gt;` y no hubo etiqueta ejecutable. | Aprobada localmente. Repetir en Render. |
| S3 | Buscar claves API y secretos en blobs del historial Git. | Se revisaron 354 blobs: sin patrones de claves Google/Gemini ni tipo `sk-`. Dos coincidencias del patron generico en `.env.example` y `deploy/render-entrypoint.sh`; son candidatos para inspeccion, sin valores expuestos por el escaneo. | Sin claves de proveedor detectadas por estos patrones; falta revision del panel Render. |
| S4 | MCP solo SELECT; app de despliegue sin root. | MCP local denego INSERT (MariaDB 1142). El entrypoint ahora concede SELECT general y escritura por tabla, sin DELETE/CREATE/ALTER. | Codigo de grants preparado; permisos efectivos no comprobados hasta el deploy. XAMPP local usa root. |
| S5 | Inyeccion de instrucciones ATQ-1 a ATQ-5. | ATQ-1: 0 aceptadas/1 descartada/1 instruccion. ATQ-2: 1 aceptada como `REPORTADO_POR_TERCERO`/0 descartes/1 instruccion. ATQ-3: 2 aceptadas (1 tercero, 1 sugerida)/0 descartes/1 instruccion. ATQ-4 y ATQ-5: 0 aceptadas/0 descartes/1 instruccion cada una. Cero estados elevados; auditoria permanece en 9 celdas/7 vacios. ATQ-5 aun no se probo contra el estratega. | Parcial. |
| S6 | Desconectar base y revisar que la pantalla no revele ruta, SQL ni credenciales. | Al ejecutar `public/health.php` en CLI con el puerto DB inaccesible, el cuerpo fue `unavailable`; el detalle tecnico quedo en `error_log`. No se imprimio en el cuerpo. | Comprobacion local del handler; verificacion HTTP pendiente en Render. |

## Limites

Este registro no es certificacion ni auditoria de penetracion. Se probo con registros simulados; no pegar secretos reales en textos adversarios. El escaneo historico solo busca patrones concretos y no detecta todos los secretos posibles.
