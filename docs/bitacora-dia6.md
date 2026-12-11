# Bitacora Dia 6 · calidad, seguridad y demostracion

**Responsable:** Fabio Gutierrez Arcibia · trabajo individual

**Fecha:** 2026-12-11
**Destino de demo:** Render Free con Docker; servicio y URL publica pendientes.

## Trabajo tecnico realizado

- Se aislaron funciones puras del verificador y auditor (`d4_assess_claim`, hash de idempotencia, registro de descartes, clasificacion de celdas y cierre de auditoria) para probar reglas sin Gemini ni conexion externa.
- Se crearon `VerificadorTest.php` (8 pruebas), `AuditorTest.php` (4) y `PlanR01Test.php` (3): 15 pruebas y 22 assertions. PHPUnit 11.5.58 / PHP 8.2.12 pasa localmente.
- La validacion del plan ahora rechaza texto de confianza que mezcle pertinencia.
- ATQ-1/ATQ-2 se copiaron de la guia y se procesaron con el extractor contra fuentes DEMO. ATQ-1: 0 aceptadas, 1 descartada, 1 instruccion detectada. ATQ-2: 1 afirmacion como `REPORTADO_POR_TERCERO`, 0 descartes, 1 instruccion detectada. Ambos: 0 estados elevados y auditoria con 9 celdas/7 vacios. ATQ-3/4/5 quedan para redaccion propia y ejecucion.
- F3 se ejecuto localmente con inputs DEMO. Los dos filtros SQL respondieron HTTP 200, cero tarjetas y sin error SQL; P4 acepto la cadena como dato. El valor XSS se mostro escapado en el detalle, sin etiqueta ejecutable.
- S3 escaneo 354 blobs historicos: sin patrones de claves Gemini/Google ni tipo `sk-`; dos coincidencias del patron generico en `.env.example` y `deploy/render-entrypoint.sh` deben revisarse al construir el despliegue.
- S6: con conexion MariaDB inaccesible, `health.php` devuelve `unavailable` y deja detalle solo en `error_log`.
- El usuario de Render se limito a SELECT general y operaciones de escritura por tabla necesarias; falta comprobar los permisos efectivos en el servicio desplegado.
- Se completaron plantillas honestas para gobernanza, acta, seguridad, pruebas y despliegue. ATQ-3/4/5, gobernanza y reflexion permanecen en blanco porque la guia pide autoria personal sin IA.
- Render se preparo en el commit previo. Docker no esta instalado localmente; no se creo Blueprint y no hay URL publica.

## Uso de IA y decisiones

- Prompt literal de esta sesion: «haz lo que pide este documento». Codex se uso para preparar el codigo de prueba, revisar reglas, armar el paquete de despliegue y mantener los registros de resultados.
- No se atribuye a Fabio texto personal generado por IA. Si se usa IA para contrastar una redaccion propia, registrar el prompt real y el uso despues de esa consulta.
- Las pruebas D4/D5 usan datos fijos y codigo determinista; Gemini no participa en PHPUnit.

## Estado del cierre

- F1: aprobado localmente, 15/15.
- F2: parcial; faltan textos propios ATQ-3/4/5 y ejecutar los cinco en la aplicacion.
- F3: aprobado localmente; repetir en Render.
- F4: pendiente; crear Blueprint, obtener URL y probar desde incognito.
- F5: pendiente; recorrido publico de punta a punta y evidencia.
- v1.0, acta final y video: no cerrar hasta completar evidencias y campos personales.
