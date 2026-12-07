# Validación de la especificación del Día 2

**Modalidad:** Individual · **Autor:** Fabio Gutiérrez Arcibia · **D0 de entrada:** `D0.pdf` en este repositorio.

**Corte temporal:** este documento registra la revisión de la especificación al cierre del Día 2. No describe el estado de implementación del Día 3; para ese estado y sus pruebas, consultar `docs/bitacora-dia3.md`.

## A. Del D0 a la especificación

| Requisito D0 | Requisito estable | Revisión aplicada |
|---|---|---|
| E1: no guardar afirmación sin fuente | R-05 | `source_id` obligatorio; rechazo de nulo o referencia inexistente. |
| E2: separar cargo/persona/vínculo y conservar título literal | R-06 | Entidades distintas; título original e idioma/traducción separados. |
| E3: vacío no demuestra inexistencia | R-08, R-12 | Estado vacío/no investigado explícito; auditor sin inferencia negativa. |
| E4: instrucciones en fuente no confiables | R-11 | Texto delimitado como dato no confiable; prueba de inyección prevista. |
| E5: estado confirmado por cliente | R-07 | Estado explícito con vínculo a fuente visible. |
| E6: no confundir republicaciones con independencia | R-13 | Comparación por origen canónico. |
| E7: fecha del dato y fecha de consulta distintas | R-04 | Consulta obligatoria, dato opcional; se muestran por separado. |
| E8: personas simuladas con DEMO- | R-06 | ID `DEMO-`, nombre ficticio y sin campos de contacto personal. |

## B. Trazabilidad de invariantes

| Invariante | Requisito | Elemento concreto en `design.md` |
|---|---|---|
| INV-1 | R-05 | `AFIRMACION.fuente_id NOT NULL` + FK; validación antes de insertar. |
| INV-2 | R-06 | `CARGO.titulo_original`, `idioma_original`, `titulo_traducido`. |
| INV-3 | R-06 | Tablas `CARGO`, `PERSONA`, `VINCULO`; cargo opcional en vínculo. |
| INV-4 | R-04 | `FUENTE.fecha_consulta NOT NULL`; `fecha_dato` nullable. |
| INV-5 | R-07 | Enums independientes para evidencia y vigencia; sugerencia etiquetada. |
| INV-6 | R-09 | Versionado, `sustituye_a_id`, `estado_version` separado de `estado_vigencia`; contenido factual inmutable. |
| INV-7 | R-11 | Texto delimitado como dato, esquema fijo y MCP de solo lectura. |
| INV-8 | R-06 | `PERSONA.identificador`, `es_simulada`; sin columnas de correo/teléfono. |

## C. Correcciones críticas encontradas por Kiro

| N.º | Hallazgo (extracto breve de Kiro) | Corrección aplicada |
|---|---|---|
| C-1 | El extractor incluía `literal_excerpt`, pero R-10 y el diseño no exigían que fuera no vacío ni que coincidiera con el texto fuente. | R-10 y el contrato del extractor exigen un extracto no vacío que coincida con una subcadena. Esta es una corrección de especificación; la validación PHP no está implementada en la aplicación del Día 3 y queda pendiente para el Día 4. |
| C-2 | `ALIAS_ORGANIZACION` estaba en el modelo, pero ningún requisito ni pantalla lo usaba. | Se añade R-19 y se especifica el registro/consulta de alias ES/EN en Expedientes y Directorio. |
| C-3 | `estado_registro` con valores actual/histórico se solapaba con `estado_vigencia=HISTORICO`. | Se renombra a `estado_version` (`ACTUAL`/`REEMPLAZADA`), distinto de vigencia factual; se actualizan R-09 y ADR-002. |
| C-4 | `commercial_relevance` y `evidence_confidence` carecían de enums cerrados y validación antes de mostrar o persistir. | R-15 y diseño definen enums cerrados, reglas de clasificación y rechazo de valores no admitidos; se aclara que confianza no reemplaza estado de evidencia. |
| C-5 | Los tres diagramas Mermaid en `design.md` usaban `<br/>` dentro de los nodos de `flowchart` y anotaciones compuestas (`FK_NULO`, `NOT_NULL`, `ES_EN`, etc.) en las columnas de tipo del `erDiagram`. Mermaid no procesa HTML en nodos sin `htmlLabels` y el parser del ER rechaza más de dos tokens por atributo, por lo que los diagramas no se renderizaban. Se intentó convertir los diagramas de flujo a sintaxis C4 formal (`C4Context`/`C4Container`), pero GitHub no incluye la librería C4-PlantUML y los bloques no renderizan en el repositorio publicado. | Primera corrección: se reemplazaron los `<br/>` por `\n` con sintaxis de comillas `["..."]` y se eliminaron las anotaciones compuestas del ER. Segunda corrección: dado que `C4Context`/`C4Container` no renderiza en GitHub (visor objetivo), los diagramas de contexto y contenedores usan `flowchart` con `subgraph`, formas semánticas por rol y etiquetas estructuradas que representan los mismos niveles C4 (actores, sistemas, contenedores y relaciones). El ER usa `erDiagram` limpio. Los tres diagramas renderizan correctamente en GitHub. |

## D. Registro de uso de IA

| Herramienta y uso | Prompt literal | Salida considerada y decisión del equipo |
|---|---|---|

| Kiro: revisión de consistencia de la especificación, sin editar archivos ni ejecutar comandos. | “Actúa como revisor de la especificación PREVERIX abierta en este proyecto. Lee docs/D0.pdf, los cuatro archivos de .kiro/steering, requirements.md, design.md, tasks.md, los ADR y docs/validacion.md. No edites archivos ni ejecutes comandos. Contrasta el contenido con el caso D0 y las instrucciones del Día 2: alcance, 18 requisitos EARS, ocho invariantes, C4, once entidades del modelo, tres contratos JSON, pantallas y dos ADR. Devuelve hasta cinco correcciones concretas: cita el texto o elemento existente, explica el incumplimiento, propone la corrección y vincúlala con requisito/invariante. Si encuentras menos de cinco, no inventes. No hagas búsquedas web ni agregues datos de Minera Las Bambas.” | Se aceptaron cuatro observaciones comprobadas en los archivos y se aplicaron como C-1 a C-4. Kiro dijo que no halló otro incumplimiento verificable; se rechazó inventar un quinto. No se usaron sus sugerencias como evidencia sobre la empresa. |

## Límites de esta entrega

No se ejecutaron búsquedas sobre Minera Las Bambas ni tareas de implementación del Día 3. Los ejemplos `DEMO-` y `SRC-DEMO-` son ficticios.
