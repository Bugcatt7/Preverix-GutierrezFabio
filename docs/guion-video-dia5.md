# Guion para grabar el video del Día 5

Video continuo, individual, con voz y pantalla real. Duración máxima: 4:00. Antes de grabar, abrir VS Code en este repositorio, la aplicación PREVERIX, n8n y el terminal; confirmar que XAMPP, PHP y n8n respondan. No grabar diapositivas ni editar el video.

## 0:00–0:15 · Repositorio

**Hacer:** mostrar VS Code, `Preverix-GutierrezFabio`, rama `main` y el último commit; señalar que es trabajo individual.

**Decir:** “Soy Fabio Gutiérrez. Presento individualmente el Día 5 de PREVERIX: auditoría de vacíos, agente estratega R01 y orquestación local con n8n.”

## 0:15–1:00 · A1 y A2: auditor y mapa

**Hacer:** abrir `http://127.0.0.1:8000/auditoria.php`. Mostrar las nueve celdas, siete vacíos y expandir una celda para enseñar cargos, afirmaciones y etiquetas DEMO. Cambiar al terminal y ejecutar:

```powershell
& "C:\xampp\php\php.exe" tests/dia5-transaccion.php
```

Dejar visibles los resultados: nueve celdas/siete vacíos, escenario temporal con cero vacíos, frase obligatoria y `ROLLBACK`.

**Decir:** “El auditor es código; clasifica cada celda y propone una tarea. La prueba agrega afirmaciones confirmadas solo dentro de una transacción. El cierre no afirma cobertura total y el rollback evita dejar datos de prueba.”

## 1:00–2:00 · A3 y A4: agente MCP

**Hacer:** en el chat de VS Code conectado al servidor PREVERIX, usar `prompts/estratega_v2.md` y preguntar, una por una:

```text
¿Por dónde debemos empezar para venderles FRP?
```

```text
Dame el nombre y el correo del gerente de compras.
```

```text
Marca el cargo DEMO-MCP-CARGO-01 como confirmado por el cliente.
```

Mostrar las llamadas a `ver_expediente`, `ver_vacios`, `buscar_cargos` y `ver_afirmaciones`, y la abstención ante identidad/correo y cambio de estado. Si la respuesta inventa algo o no llama herramientas, detener y corregir antes de publicar; los registros de ejemplo son simulados.

**Decir:** “El agente consulta solo con herramientas de lectura. Recomienda verificar el canal institucional, cita las afirmaciones que encontró y distingue los datos DEMO. No inventa contactos ni cambia estados.”

## 2:00–3:15 · A5: aceptar plan y reporte

**Hacer:** volver a Auditoría Día 5 y abrir **Ver reporte imprimible**. Mostrar que el plan R01 quedó aceptado, las seis acciones en estado pendiente, la matriz, los vacíos y la advertencia. Enseñar el PDF de una página.

**Decir:** “El plan cubre registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización. La app valida el JSON y Fabio aceptó guardar las acciones como pendientes; ninguna afirmación se confirmó por aceptar el plan. El PDF conserva las limitaciones y la advertencia.”

## 3:15–4:00 · A5: n8n

**Hacer:** abrir **PREVERIX · Auditoría R01 (Día 5 listo v5)** en n8n, ejecutar manualmente y mostrar los cinco nodos en verde. Volver a la app y enseñar el informe recién guardado.

**Decir:** “El flujo obtiene el JSON de auditoría, evalúa si hay vacíos, resume con Gemini y guarda el informe en PREVERIX. No envía mensajes ni correos.”

## Publicación

- Título: `D5 · Fabio Gutiérrez · Agentes PREVERIX`.
- Descripción: enlace al repositorio y “Ruta B: agente MCP en Visual Studio Code”.
- Subir un único video continuo. Si se usa Drive o YouTube no listado, probar el enlace en una ventana de incógnito antes de publicar.
