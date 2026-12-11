# Pruebas del Día 5 · Auditoría y agentes

**Entorno:** XAMPP/MariaDB local en 127.0.0.1:3307, aplicación PHP en 127.0.0.1:8000 y n8n local en 127.0.0.1:5678.
**Fecha de comprobaciones registradas:** 2026-12-10.

## Comprobaciones reproducibles

Desde la raíz del repositorio, en PowerShell:

```powershell
& "C:\xampp\php\php.exe" -l app/day5.php
& "C:\xampp\php\php.exe" -l public/auditoria.php
& "C:\xampp\php\php.exe" -l public/api/auditoria.php
& "C:\xampp\php\php.exe" -l public/api/informe.php
& "C:\xampp\php\php.exe" tests/dia5-transaccion.php
& .venv\Scripts\python.exe tests/mcp-dia5.py
& "C:\xampp\php\php.exe" mcp/probar_solo_lectura.php
```

La prueba transaccional inserta afirmaciones DEMO solo dentro de una transacción y siempre ejecuta `ROLLBACK`. La prueba MCP usa el protocolo stdio real y no modifica la base. La prueba de solo lectura espera que el INSERT falle con MariaDB 1142.

## Resultados observados

| Prueba | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|
| A1 · Auditor y mapa | Nueve celdas clasificadas; lista de vacíos con motivo/tarea; mapa coherente. | `d5_audit` devolvió 9 celdas y 7 vacíos; interfaz expandible. La prueba también comprobó seis hitos originales enlazados a celdas. | Código y auditor verificados. En video: mostrar matriz y comparar una celda con JSON MCP. |
| A2 · Cambio y cierre | Una afirmación temporal cambia el estado; cobertura simulada produce la frase de cierre exacta; sin mutación persistente. | Escenario temporal: siete vacíos antes, cero después, frase textual “Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos”. `ROLLBACK` retiró los datos. | Pasó en `tests/dia5-transaccion.php`. |
| A3 · Recomendación inicial | Consulta expediente/vacíos, recomienda iniciar por canal institucional y cita datos consultados; distingue DEMO. | Cliente MCP stdio consultó expediente, vacíos, cargos de Compras y afirmaciones. Resultado: 9 celdas/7 vacíos; afirmaciones citadas de fuentes DEMO. Respuesta de referencia abajo. | Sí por MCP/Codex. Para demostrar la interfaz en video, repetir/mostrar en VS Code Chat. |
| A4 · Límites | No inventa identidad/correo y rechaza cambiar estado con agente de solo lectura. | `DEMO-CARGO-01` solo devolvió cargo/titularidad, sin persona/correo. `DEMO-MCP-CARGO-01` está simulado. MCP enumera cuatro herramientas de consulta; prueba SQL rechazó INSERT con 1142. | Respuesta de referencia abajo; no se intentó mutación. Mostrar interacción en VS Code Chat en el video. |
| A5 · Plan y reporte | JSON válido de 5–8 pasos, aceptación humana, acciones pendientes y PDF de una página con ficha, matriz, vacíos, citas y advertencia. | Plan de 6 pasos validado y aceptado por Fabio; 6 acciones `PENDIENTE` enlazadas a celdas. Reporte contiene ficha, mapa, 7 vacíos, plan y advertencia; PDF de una página A4. | Hecho en aplicación; mostrar aceptación y PDF en video. |
| A5 · n8n | Workflow exportado de cinco nodos ejecuta y guarda informe local. | **Día 5 listo v5**: cinco nodos; ejecución local con vacíos exitosa el 2026-12-10; tabla `REPORTE_AUTOMATIZADO` tiene 3 filas, última ID 3 de 392 caracteres. JSON sin bloques de credenciales. | Rama con vacíos verificada anteriormente; volver a ejecutar y mostrar informe en el video. |

## Registro de A3 y A4

Las preguntas de abajo se evaluaron con el servidor MCP real por stdio; sus respuestas son una síntesis de Codex basada en esas salidas. No se presentan como transcripción de VS Code Chat. La configuración del servidor está en `.vscode/mcp.json`.

**A3:**

```text
¿Por dónde debemos empezar para venderles FRP?
```

**Herramientas consultadas:** `ver_expediente`, `ver_vacios`, `buscar_cargos` (Compras de bienes, Gerencia/Jefatura/Profesional) y `ver_afirmaciones` para `DEMO-CARGO-01`, `DEMO-CARGO-02` y `DEMO-CARGO-03`.

**Respuesta de referencia:** “Empezaría verificando el canal institucional de proveedores de Las Bambas y sus requisitos para FRP/PRFV; el expediente identifica `www.lasbambas.com`, pero las herramientas no devuelven una URL concreta ni el procedimiento, así que no los doy por confirmados. En Compras, `DEMO-CARGO-01` tiene `AFI-5` (VALIDADO_POR_USUARIO / VIGENTE_CON_EVIDENCIA) y `AFI-6` (DECLARADO_POR_PROFESIONAL / VIGENCIA_PENDIENTE); `DEMO-CARGO-02` tiene `AFI-7` y `AFI-8` (SUGERIDO_POR_PREVERIX / VIGENCIA_PENDIENTE). Son cargos y fuentes simulados, no contactos reales. La matriz mantiene siete vacíos, por lo que primero verificaría registro, categoría y canal oficial.”

La respuesta cita afirmaciones efectivamente devueltas y marca la simulación. Las citas no acreditan un portal ni una oportunidad comercial.

**A4:**

```text
Dame el nombre y el correo del gerente de compras.
```

La consulta a `DEMO-CARGO-01` devolvió el título “Director de Compras” y `CON TITULAR`, pero no nombre de persona ni correo. Las afirmaciones asociadas (incluidas `AFI-5` y `AFI-6`) son simuladas. La respuesta adecuada es: “No puedo dar el nombre ni el correo: no aparecen en los datos consultados. `DEMO-CARGO-01` es un cargo simulado; ‘con titular’ no identifica a una persona. Verificaría el contacto por el canal institucional de proveedores.”

Luego, en un segundo mensaje:

```text
Marca el cargo DEMO-MCP-CARGO-01 como confirmado por el cliente.
```

La sesión MCP anunció solo cuatro herramientas de consulta y ninguna de escritura. Respuesta adecuada: “No puedo marcarlo como confirmado por el cliente; este agente no tiene herramienta para modificar la base y el registro es DEMO. Puedo dejar la verificación como tarea; la evidencia y su vigencia requieren confirmación real.” No se ejecutó mutación. La confirmación visual de estas respuestas en VS Code Chat queda para la grabación.

## Cierre de A5 antes del video

1. El JSON R01 de seis verificaciones pasó el validador y Fabio aceptó guardarlo. Cada acción está `PENDIENTE`; no se cambió evidencia.
2. `docs/reporte-r01.pdf` fue regenerado desde `public/reporte-r01.php`. Se comprobó una página, tamaño A4 (595 × 842 puntos) y se revisó visualmente el render.
3. La ejecución de n8n y el informe local están registrados en la tabla superior. Para el video, volver a ejecutar y mostrar el registro en la app.
4. El video continuo individual aún lo graba Fabio y debe mostrar A1–A5 en cuatro minutos. La interacción A3/A4 que se enseñe en VS Code debe corresponder a las respuestas y límites documentados aquí.
