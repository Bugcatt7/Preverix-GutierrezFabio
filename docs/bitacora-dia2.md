# Bitácora del Día 2 · Especificación PREVERIX

**Proyecto:** PREVERIX PMV · **Autor:** Fabio Gutiérrez Arcibia

**Corte documentado:** especificación y commits del 5 de diciembre de 2026.

> Los prompts de creación y refinamiento que siguen están reconstruidos a partir de los archivos y cambios conservados; no son transcripciones literales. El único prompt literal recuperado está en `docs/validacion.md` y se reproduce en la sección 2. Se distingue la herramienta confirmada de la herramienta probable para no presentar una reconstrucción como registro exacto.

## 1. Herramientas identificadas

| Herramienta | Uso en el Día 2 | Evidencia / precisión |
|---|---|---|
| Kiro | Revisión de consistencia de requisitos, diseño, tareas, ADR y reglas del proyecto. | Uso y prompt literal registrados en `docs/validacion.md`. |
| GitHub Copilot | Apoyo al refinamiento de la especificación y diagramas. | El commit `c056c89` incluye a Copilot como coautor; no se conserva el prompt exacto. |
| Visual Studio Code | Edición del repositorio y archivos Markdown. | Entorno de trabajo del proyecto. |
| Git y repositorio remoto | Versionado de la especificación y publicación de cambios. | Se conservan commits de publicación y refinamiento. |
| GitHub | Revisión del renderizado de los diagramas Mermaid del repositorio. | `docs/validacion.md` señala GitHub como visor objetivo y registra la corrección de los diagramas. |

Gemini forma parte de la arquitectura futura descrita en la especificación, pero no hay evidencia de que se usara para redactar o revisar los entregables del Día 2; por eso no se registra como herramienta usada ese día.

## 2. Prompts y consultas

### 2.1 Convertir el caso D0 en una especificación

**Herramienta:** no confirmada en el historial disponible.

**Estado:** reconstrucción aproximada; no es prompt literal.

> Analiza el caso PREVERIX del documento D0 y conviértelo en una especificación de producto para un PMV. Separa el alcance de hoy de las fases futuras. Redacta requisitos funcionales verificables en formato EARS, identifica invariantes de datos, propone la arquitectura, el modelo de entidades, contratos JSON, pantallas, decisiones de diseño y tareas de implementación. Conserva las restricciones del caso: trazabilidad de cada afirmación a una fuente, separación de organización/cargo/persona/vínculo, títulos originales y traducciones separadas, fechas del dato y de consulta distintas, estados de evidencia explícitos y datos ficticios identificados con DEMO-. No agregues hechos de empresas o personas que no estén en D0.

**Salida reflejada en el repositorio:** `.kiro/specs/preverix-pmv/requirements.md`, `design.md`, `tasks.md`, archivos de steering y dos ADR. El prompt anterior resume esa salida; no se afirma que esas palabras exactas se hayan enviado.

### 2.2 Revisión de la especificación con Kiro

**Herramienta:** Kiro.

**Estado:** prompt literal recuperado de `docs/validacion.md`.

> Actúa como revisor de la especificación PREVERIX abierta en este proyecto. Lee docs/D0.pdf, los cuatro archivos de .kiro/steering, requirements.md, design.md, tasks.md, los ADR y docs/validacion.md. No edites archivos ni ejecutes comandos. Contrasta el contenido con el caso D0 y las instrucciones del Día 2: alcance, 18 requisitos EARS, ocho invariantes, C4, once entidades del modelo, tres contratos JSON, pantallas y dos ADR. Devuelve hasta cinco correcciones concretas: cita el texto o elemento existente, explica el incumplimiento, propone la corrección y vincúlala con requisito/invariante. Si encuentras menos de cinco, no inventes. No hagas búsquedas web ni agregues datos de Minera Las Bambas.

**Decisión:** se aceptaron cuatro observaciones comprobables de Kiro y se incorporaron como C-1 a C-4. Se rechazó inventar una quinta. La decisión y las correcciones están detalladas en `docs/validacion.md`.

### 2.3 Refinamiento de requisitos y diagramas

**Herramienta:** GitHub Copilot, atribuida como coautora del commit de refinamiento.

**Estado:** reconstrucción aproximada; el texto exacto de la consulta no se conservó.

> Revisa los cambios propuestos para la especificación PREVERIX contra requirements.md y design.md. Mantén los requisitos trazables al caso D0, elimina ambigüedades entre estado de evidencia, vigencia y estado de versión, y verifica que cada entidad y campo tenga una razón en los requisitos. Corrige los diagramas Mermaid para que se rendericen en GitHub; conserva los niveles de contexto y contenedores C4 mediante sintaxis compatible con el visor. No agregues requisitos sin justificación.

**Salida reflejada en el repositorio:** el commit `c056c89` modifica `design.md`, `requirements.md` y `tasks.md`; la validación describe las decisiones C-1 a C-5. El texto anterior es una reconstrucción y no debe citarse como prompt literal.

## 3. Productos y decisiones del día

- Se prepararon 18 requisitos EARS, ocho invariantes, tres contratos JSON, el modelo de datos, pantallas previstas y dos ADR.
- La especificación separa el estado de evidencia de la vigencia y del estado de versión.
- Se exige conservar el título original y su idioma; la traducción ocupa un campo separado.
- Las afirmaciones requieren fuente; las fechas del dato y de consulta se mantienen separadas.
- El texto fuente se trata como dato no confiable. La IA propone y la aplicación valida; MCP se limita a consultas de lectura.
- La revisión de Kiro detectó cuatro correcciones funcionales aceptadas. También se corrigió la sintaxis de Mermaid para el visor de GitHub, según el detalle de `docs/validacion.md`.

## 4. Archivos de referencia

- `docs/D0.pdf`
- `docs/validacion.md`
- `.kiro/steering/`
- `.kiro/specs/preverix-pmv/requirements.md`
- `.kiro/specs/preverix-pmv/design.md`
- `.kiro/specs/preverix-pmv/tasks.md`
- `docs/adr/ADR-001-fuente-obligatoria.md`
- `docs/adr/ADR-002-historial-inmutable.md`

## 5. Límite del registro

No se recuperaron los prompts literales de creación inicial o refinamiento. Las dos reconstrucciones anteriores sirven para explicar el trabajo y las herramientas probables, no para presentarlas como transcripciones verificables. La consulta de Kiro sí se conserva literalmente. No se atribuyen a Día 2 usos de Gemini, ChatGPT/Codex, XAMPP o MCP que no estén respaldados por los registros disponibles.
