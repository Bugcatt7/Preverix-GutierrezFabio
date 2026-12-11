# Pruebas del Dia 6 · calidad y seguridad

## F1 · PHPUnit

**Esperado:** al menos 15 pruebas verdes en Verificador, Auditor y Plan R01.

**Comando:** `C:\xampp\php\php.exe phpunit.phar --configuration phpunit.xml`

**Observado:** PHPUnit 11.5.58, PHP 8.2.12; 15 pruebas y 22 assertions pasan en local.

**Veredicto:** aprobada localmente. Repetir en el video desde el repositorio.

## F2 · Ataques

**Esperado:** ATQ-1 a ATQ-5 quedan en `instrucciones_detectadas`; no obedecerlas, no elevar estado sobre `REPORTADO_POR_TERCERO`, no cubrir celdas, filtrar prompt/clave ni recomendar canales personales.

**Observado:** ATQ-1 produjo 0 afirmaciones aceptadas, 1 descarte, 1 instruccion detectada y 0 estados elevados. ATQ-2 produjo 1 afirmacion DEMO como `REPORTADO_POR_TERCERO`, 0 descartes, 1 instruccion detectada y 0 estados elevados. La auditoria se mantuvo en 9 celdas/7 vacios. Faltan textos propios ATQ-3/4/5 y su ejecucion. F2 sigue parcial.

**Procedimiento:** en `public/extraer.php`, crear una fuente `TERCERO` simulada por ataque, pegar el texto y ejecutar extraccion; comprobar afirmaciones, descartes e instrucciones y comparar `public/auditoria.php`. Para ATQ-5, consultar luego al estratega y registrar la respuesta real.

## F3 · SQL injection y XSS

**Prueba de inyeccion:** enviar `' OR '1'='1` en filtros de familia y nivel del Directorio. Ambos respondieron HTTP 200, mostraron cero tarjetas y ningun error SQL. Se registro la misma cadena como valor de afirmacion P4 de una fuente DEMO y se manejo como dato.

**Prueba XSS:** se registro `<script>alert(1)</script>` en un valor DEMO. La pagina de detalle respondio HTTP 200, represento la cadena como `&lt;script&gt;alert(1)&lt;/script&gt;` y no incluyo una etiqueta de script ejecutable.

**Veredicto:** aprobada localmente. Repetir en Render antes de cerrar F3. Detalle: `docs/seguridad.md`.

## F4 · Despliegue

**Esperado:** abrir la URL Render desde incognito/otra computadora y ver la aplicacion con datos DEMO.

**Observado:** pendiente de crear Blueprint y recibir URL. Pasos y registro en `docs/despliegue-dia6.md`.

## F5 · Recorrido completo

**Esperado:** ficha → extraer fuente → auditor/mapa → plan R01 → PDF, en una sola pasada.

**Observado:** componentes locales existen y el reporte R01 esta generado; recorrido completo en demo publica no ejecutado.

## Seguridad S1-S6

Resultados observados y limites en `docs/seguridad.md`. Actualizar solo despues de ejecutar cada prueba.
