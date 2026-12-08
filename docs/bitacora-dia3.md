# Bitácora del Día 3 · Base de evidencias y aplicación núcleo

**Proyecto:** PREVERIX PMV · **Autor:** Fabio Gutiérrez Arcibia
**Estado:** borrador de cierre documental; revisar y completar los puntos marcados como pendientes antes de entregar.

> Esta bitácora registra lo que se observa en el repositorio. La existencia de código o datos semilla no demuestra que la base se haya importado ni que las pantallas y pruebas se hayan ejecutado en vivo.

> **Ajuste de alcance posterior:** tras contrastar la aplicación con el Documento 3, se retiraron de la interfaz las pantallas de datos maestros, matriz y acciones, que no forman parte de sus cuatro pantallas principales. Sus tablas y datos semilla permanecen, ya que el documento sí exige las entidades y conteos de matriz y acciones. Las pruebas históricas de esas pantallas, descritas abajo, corresponden a la versión anterior a este ajuste.

## A. Prompts utilizados

El registro del trabajo de especificación del Día 2 está en [`bitacora-dia2.md`](bitacora-dia2.md). Esta sección documenta únicamente prompts vinculados al trabajo y verificación del Día 3.

| Artefacto | Herramienta | Prompt o transcripción disponible | Estado |
|---|---|---|---|
| Esquema SQL | No confirmada | No se conserva el prompt literal. | No reconstruido. |
| Datos semilla | No confirmada | No se conserva el prompt literal. | No reconstruido. |
| Aplicación PHP | No confirmada | No se conserva el prompt literal. | No reconstruido. |
| Revisión de consistencia de la especificación | Kiro | “Actúa como revisor de la especificación PREVERIX abierta en este proyecto. Lee docs/D0.pdf, los cuatro archivos de .kiro/steering, requirements.md, design.md, tasks.md, los ADR y docs/validacion.md. No edites archivos ni ejecutes comandos. Contrasta el contenido con el caso D0 y las instrucciones del Día 2: alcance, 18 requisitos EARS, ocho invariantes, C4, once entidades del modelo, tres contratos JSON, pantallas y dos ADR. Devuelve hasta cinco correcciones concretas: cita el texto o elemento existente, explica el incumplimiento, propone la corrección y vincúlala con requisito/invariante. Si encuentras menos de cinco, no inventes. No hagas búsquedas web ni agregues datos de Minera Las Bambas.” | Prompt literal registrado en `docs/validacion.md`. |

## B. Tres explicaciones de código/SQL

Explicaciones preliminares basadas en el código presente. El autor debe revisarlas y ajustarlas a sus propias palabras antes de entregar.

1. **`database/schema.sql`, tabla `AFIRMACION`:** `fuente_id` es `NOT NULL` y tiene una clave foránea a `FUENTE`. Esto impide insertar una afirmación sin fuente o con un identificador de fuente inexistente (INV-1).
2. **`database/schema.sql`, triggers de `AFIRMACION`:** el trigger de actualización solo permite cambiar una versión actual a reemplazada, conservando sus campos factuales; el trigger de borrado rechaza eliminar afirmaciones. La corrección debe insertarse como una nueva versión (INV-6).
3. **`public/afirmaciones.php`, acción `correct_claim`:** la aplicación inicia una transacción, bloquea la afirmación actual, la marca como reemplazada e inserta la siguiente versión con `sustituye_a_id`. Si la operación falla, revierte la transacción para no dejar la secuencia a medias (INV-6).

## C. Estado de tareas de `tasks.md`

Estado basado en archivos y en las verificaciones anotadas en la sección F. Las pruebas locales se ejecutaron en una copia aislada y no se grabaron en video.

| Tarea | Estado observado | Evidencia / pendiente |
|---|---|---|
| T-01 | Implementado y verificado | `index.php` redirige al PMV y `public/health.php` responde `ok` cuando consulta MariaDB; verificación HTTP 200 en entorno aislado. |
| T-02 | Implementado y cargado | `database/schema.sql` define las once entidades indicadas por el diseño; se importó en MariaDB aislado junto con el seed. |
| T-03 | Implementado y comprobado parcialmente | Se probaron `NOT NULL`, FK, estados/enums, unicidad lógica de versiones, triggers, fecha de consulta y marcas `DEMO-`. La revisión funcional de INV-7 queda pendiente porque aún no hay extractor (T-16). |
| T-04 | Implementado y verificado | P1 creó y editó un expediente con ruta obligatoria y conservó las decisiones de profundidad, modo y formato. |
| T-05 | Implementado (alta/consulta) | `public/maestros.php` permite registrar y consultar organizaciones, alias, sedes, cargos, personas y vínculos. Se validan los prefijos simulados y no hay campos de contacto. La edición de registros existentes queda como mejora posterior. |
| T-06 | Implementado en código | `public/afirmaciones.php` permite registrar fuentes y valida fecha de consulta. Ejecución pendiente de evidencia. |
| T-07 | Implementado y verificado para el alcance del Día 3 | El registro exige fuente, acepta estados cerrados y conserva versiones (V1 y V4). `literal_excerpt` pertenece al extractor del Día 4 (R-10) y no está implementado en esta aplicación. |
| T-07b | Implementado y verificado | `public/acciones.php` permite crear y actualizar acciones; cada registro debe vincularse a una fuente o una celda del expediente. |
| T-08 | Implementado | Hay formularios para alta/edición de expediente y alta de fuente. La edición de una fuente no forma parte de esta tarea de construcción. |
| T-09 | Implementado y verificado | `public/matriz.php` muestra y actualiza las celdas con cinco estados cerrados; exige motivo para evidencia ausente, parcial o en conflicto. |
| T-10 | Implementado y verificado | `public/directorio.php` consulta cargos/personas, filtros, estados, fuente y etiquetas; V2, V3 y V5 se observaron por HTTP. |
| T-11 | Pendiente | No se observó flujo de revisión humana de candidatos de IA antes de persistir; esa función depende de la integración posterior. |
| T-12–T-15 | Pendientes | Esquemas e integración IA, MCP, n8n y exportación PDF no aparecen en la entrega observada; están fuera del núcleo descrito para hoy. |
| T-16 | Parcial | Se probaron por SQL restricciones de fuente, fechas, estados cerrados, unicidad, inmutabilidad, prefijos simulados y ausencia de contactos. INV-7/R-11 no puede probarse hasta integrar extractor; no se afirma que la prueba de inyección haya pasado. |
| T-17 | Verificada en entorno local aislado | Se comprobó P1 y V1–V5 contra una base temporal cargada desde los archivos actuales. La evidencia funcional está abajo; falta el video del equipo. |
| T-18 | Revisión completada; flujo bloqueado | Se revisaron las pantallas y se documentaron los defectos al final de esta bitácora. No se puede recorrer de extremo a extremo hasta implementar auditor, exportación PDF e integración de IA. |

## D. Enmiendas al diseño

El diff actual de `design.md` muestra estos cambios respecto de la versión registrada en Git:

| Qué decía | Qué dice ahora | Motivo observable |
|---|---|---|
| INV-8 describía el prefijo `DEMO-` solo para personas. | INV-8 incluye persona, cargo y fuente simulados con identificadores/referencias `DEMO-`. | Alinear la regla de simulación con cargos y fuentes presentes en el seed y en el esquema. |
| El diagrama no mostraba `CARGO.codigo`, `CARGO.es_simulado` ni `FUENTE.es_simulada`. | Esos campos se añadieron al modelo. | Representar los campos usados para identificar datos simulados. |
| `EXPEDIENTE` no mostraba `pais`. | Se añadió `pais`. | Representar el campo que usa el formulario y el esquema. |
| `ACCION` no tenía relación directa con una celda y una acción podía quedar sin motivación registrada. | Se añadió `ACCION.celda_id` y una regla que exige vincular al menos una celda o una fuente. | Cumplir la trazabilidad requerida por R-18 sin agregar una entidad al modelo. |
| El estado de investigación de celda y el estado de acción eran texto libre. | Se definieron enums cerrados y restricciones `CHECK` para que MariaDB no convierta valores inválidos en cadena vacía. | Hacer respetar los estados en bases con modo SQL no estricto. |

La bitácora registra aquí los motivos observables de estas enmiendas. No se atribuye una fecha ni una autoría histórica que no conste en el repositorio.

**Discrepancia de entidades:** el Documento 3 menciona nueve entidades, mientras el diseño corregido del Día 2, T-02 y `schema.sql` enumeran once: `ORGANIZACION`, `ALIAS_ORGANIZACION`, `SEDE`, `CARGO`, `PERSONA`, `VINCULO`, `FUENTE`, `AFIRMACION`, `EXPEDIENTE`, `CELDA_MATRIZ` y `ACCION`. Se conservan las once porque ya forman parte del modelo aprobado del Día 2. `ALIAS_ORGANIZACION` responde a R-19; `SEDE` ya estaba en el modelo y permite asociar cargos a una sede. R-19 justifica el alias, no la sede. El Documento 3 no precisa cuáles entidades omitir ni se ha recibido una corrección oficial; por eso no se elimina ninguna tabla. La discrepancia queda como riesgo de calificación pendiente de confirmación docente.

## E. Fuentes oficiales

El seed final contiene seis fuentes: tres oficiales reales y tres simuladas con prefijo `DEMO-`. Las tres fuentes oficiales se consultaron el **6 de diciembre de 2026, 22:24 (hora de Lima)**. Las fechas de consulta de las fuentes simuladas son datos de demostración.

| Fuente | Enlace | Fecha del dato | Dato concreto respaldado | Uso en el seed |
|---|---|---|---|---|
| MMG, Las Bambas | https://www.mmg.com/operations/las-bambas/ | No indicada | Ubicación de la operación cerca de Challhuahuacho y participación/operación de MMG. | Fuente 1 para afirmaciones 1 y 2. |
| MMG, Social Performance and Engagement | https://www.mmg.com/sustainability/social-performance-and-engagement/ | No indicada | MMG declara que cada sitio tiene un Plan de Participación de Grupos de Interés actualizado anualmente. | Fuente 2 para afirmación 26. |
| MMG, Annual Report 2025 | https://www.mmg.com/content/uploads/2026/04/MMG_Annual-Report-2025_MDA.pdf | Año terminado el 31 de diciembre de 2025 | Las Bambas produjo 410 834 toneladas de cobre en concentrado en 2025 (p. 29, tabla “Production”). | Fuente 3 para afirmación 3. |

Las afirmaciones reales sobre la organización usan `REPORTADO_POR_TERCERO` porque sus fuentes son publicaciones oficiales de MMG y no hay constancia de confirmación directa del cliente. `CONFIRMADO_POR_CLIENTE` se conserva solo en la afirmación 18, sobre `DEMO-PERSONA-01`, con fuente simulada; es una demostración y no representa una confirmación real ni un dato real de persona. El resto de cargos, personas y fuentes simulados siguen identificados con `DEMO-`.

## F. Pruebas funcionales P1, V1–V5 y adicionales

Se ejecutaron el **6 de diciembre de 2026** contra una copia temporal de la aplicación, con PHP 8.2.12 y MariaDB 10.4.32, cargada desde las versiones actuales de `database/schema.sql` y `database/seed.sql`. La base habitual `preverix` no se modificó. Los resultados son verificaciones funcionales por HTTP/SQL; no son el video de demostración ni sustituyen la ejecución visual frente a cámara.

| Prueba | Resultado observado | Estado |
|---|---|---|
| T-01 · salud | `health.php` devolvió HTTP 200 y `ok` al consultar `SELECT 1` en MariaDB. | Correcta |
| P1 · ruta obligatoria | La pantalla renderiza ruta con `required`; el POST de creación sin ruta fue rechazado. Una creación y posterior edición conservaron ruta, profundidad, modo y formato de reporte. | Correcta |
| V1 · aplicación | Un POST a `afirmaciones.php` sin `fuente_id` fue rechazado con el error “fuente debe ser un identificador válido”; no se insertó ninguna afirmación de prueba sin fuente. | Correcta |
| V1 · base de datos | Un `INSERT` directo con `fuente_id = NULL` falló por la restricción `NOT NULL`. | Correcta |
| V2 · título original y traducción | La respuesta de `detalle.php?tipo=CARGO&sujeto_id=2` contenía “Procurement Manager” y “Gerente de Compras” en campos separados. | Correcta |
| V3 · relaciones faltantes | La respuesta de `directorio.php` mostró “Sin titular registrado” y “Sin cargo asociado”. | Correcta |
| V4 · historial inmutable | Se corrigió la afirmación #6: la versión 1 quedó `REEMPLAZADA` y la versión 2 nueva quedó `ACTUAL`, con `sustituye_a_id = 6`; el valor anterior permaneció. | Correcta |
| V5 · estado y simulación | El directorio respondió HTTP 200 e incluyó “Confirmado por cliente”, “Sugerido por PREVERIX”, “Fuente simulada” y la aclaración “Estado ilustrativo: no confirma al cliente real”. Sin embargo, la base local configurada aún tiene tres afirmaciones reales de organización como `CONFIRMADO_POR_CLIENTE`, mientras el seed actual las marca `REPORTADO_POR_TERCERO`; repetir V5 con una base limpia antes de grabar. | Revalidar con seed actual |
| T-05 · datos maestros | La pantalla respondió; rechazó un cargo marcado simulado cuyo código no llevaba `DEMO-` y registró una persona ficticia con prefijo válido. | Correcta |
| T-09 · matriz | La aplicación rechazó `SIN_EVIDENCIA` sin motivo y guardó el estado con motivo. También rechazó marcar `EVIDENCIA_ENCONTRADA` cuando la celda solo tiene registros simulados o no tiene afirmación con fuente real vinculada. | Correcta |
| T-07b · acciones | La aplicación rechazó una acción sin fuente/celda motivadora; después registró y actualizó una con relaciones a fuente y celda del expediente. | Correcta |
| INV-8 · prefijo exacto | En una base temporal se importaron esquema y seed; MariaDB rechazó `demo-` en minúsculas para cargo, persona y fuente simulados. | Correcta |
| Trazabilidad temporal | En la importación temporal, ninguna afirmación vinculada a fuente real aparece creada antes de la fecha de consulta de su fuente. | Correcta |

En la base aislada se comprobó que una afirmación sin fuente o con FK inexistente falla; `fecha_consulta` no acepta `NULL` y `fecha_dato` sí. La configuración MariaDB del entorno no es estricta, por lo que un enum inválido se convertía a cadena vacía. Se añadieron `CHECK` de rechazo para enums de afirmación, matriz, prioridad, acciones y alias; tras recargar el esquema, los valores inválidos fueron rechazados. También fallaron acciones sin celda/fuente, actualizaciones factuales y borrados de afirmaciones, versiones lógicas duplicadas y códigos simulados sin `DEMO-` para cargo, persona y fuente. La comparación binaria nueva rechazó asimismo el prefijo `demo-` en minúsculas en las tres entidades. La consulta del esquema encontró cero columnas de correo o teléfono. La prueba se hizo en una base temporal MariaDB 10.4.32, con seis fuentes y 26 afirmaciones, y se eliminó esa base al terminar.

## G. Revisión del flujo y defectos pendientes (T-18)

| Etapa | Estado observado | Bloqueo que queda |
|---|---|---|
| Expediente | Alta/edición verificada; ruta y decisiones de trabajo obligatorias. | El endpoint de salud comprueba conexión, pero no existe manejo de migraciones de una base ya instalada. |
| Matriz | Las nueve celdas quedan en la base semilla; se retiró su pantalla de la entrega visible. | El Documento 3 exige las celdas en el seed, pero no incluye una pantalla de edición de matriz entre las cuatro pantallas principales. |
| Directorio y detalle | Lectura de cargos/personas, vínculos, fuentes, estados e historial. | Los registros maestros no se pueden editar desde la interfaz. |
| Fuentes y afirmaciones | Alta de fuentes, alta de afirmaciones y corrección por nueva versión. | No hay edición de fuente ni captura/validación de `literal_excerpt`; esto queda para la fase del extractor. |
| Acciones | Las seis acciones permanecen en la base semilla; se retiró su pantalla de la entrega visible. | El Documento 3 exige los hitos en el seed, pero no incluye una pantalla de acciones entre las cuatro pantallas principales. |
| Auditor, estrategia y reporte | No implementados en el núcleo actual. | Faltan extractor y validación de `literal_excerpt`, auditor automático, estrategia automatizada, exportación PDF, MCP y n8n; clasificados para la etapa posterior. La matriz y las acciones actuales son manuales. |

**Pendiente de evidencia de entrega:** el equipo debe grabar el video de hasta tres minutos con la aplicación visible y la voz de un integrante, según el guion del Documento 3. Las pruebas anteriores no se grabaron. Para grabar, iniciar la aplicación siguiendo el README en el entorno local del equipo.

Antes de grabar, usar una base limpia importada desde los archivos actuales: la base local configurada no coincide con el seed actual y conserva tres afirmaciones reales como `CONFIRMADO_POR_CLIENTE`. No volver a importar el seed sobre esa base existente; el README indica cargarlo una sola vez en una base vacía.

## Pendientes restantes

- Implementar `literal_excerpt` y su validación en la etapa del extractor del Día 4; la especificación ya lo exige y la validación PHP aún no existe.
- Si se obtiene una confirmación real del cliente, registrarla con su fuente; revisar con el docente que `REPORTADO_POR_TERCERO` sea la categoría adecuada para datos publicados por MMG.
- Integrar extractor y prueba de inyección en la fase prevista; la protección INV-7 no se presenta como verificada.
- Editar fuentes y registros maestros existentes solo si se requiere esa operación; actualmente los formularios cubren altas y consulta.
- Incorporar los prompts literales de esquema, seed y pantallas si se conservan; solo hay un prompt literal registrado en esta bitácora.
- Grabar y guardar el video de V1–V5 con la voz de un integrante.
