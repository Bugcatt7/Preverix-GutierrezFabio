# Requisitos de producto PREVERIX PMV

**Versión:** 1.0 · **Idioma:** español · **Base:** D0 Día 1, caso PREVERIX, steering de producto, tecnología y reglas.

## Convenciones

Cada requisito conserva un identificador estable y una condición observable. Los criterios usan EARS en español: «Cuando [condición], el sistema debe [respuesta]». Prioridad P1 = necesaria para demostrar el PMV; P2 = útil para completar el flujo del caso. No se especifican funciones excluidas del alcance.

## 1. Ficha del expediente

### R-01 Crear expediente

**Historia:** Como integrante del equipo comercial, quiero registrar un expediente de cliente y oferta para organizar el caso de entrada.

**Criterio de aceptación:** Cuando el usuario cree un expediente con cliente objetivo, oferta, ruta y objetivo definidos, el sistema debe guardarlo y mostrar su identificador y resumen. Si falta un campo obligatorio, debe señalar el campo y no crear el expediente incompleto.

### R-02 Conservar las decisiones de trabajo

**Historia:** Como equipo, quiero guardar profundidad, modo y formato de reporte para que el alcance acordado sea visible.

**Criterio de aceptación:** Cuando el usuario seleccione profundidad, modo de investigación y formato de reporte, el sistema debe persistir las tres decisiones en el expediente. Al volver a abrirlo, debe mostrarlas sin cambios.

### R-03 Exportar reporte del expediente

**Historia:** Como usuario comercial, quiero exportar un resumen que pueda revisar y conservar.

**Criterio de aceptación:** Cuando el usuario solicite el reporte de un expediente, el sistema debe generar un PDF con ficha, ruta, cargos/funciones registrados, fuentes, estados de evidencia y vigencia, vacíos y acciones; los datos sin respaldo deben conservar su etiqueta de sugerencia o pendiente.

## 2. Base de evidencias

### R-04 Registrar fechas de la fuente

**Historia:** Como auditor, quiero distinguir cuándo corresponde un dato y cuándo se consultó su fuente.

**Criterio de aceptación:** Cuando el usuario registre una fuente, el sistema debe exigir fecha de consulta y permitir que la fecha del dato quede vacía. La consulta posterior no debe sobrescribir la fecha del dato.

### R-05 Exigir fuente para guardar una afirmación

**Historia:** Como usuario del directorio, quiero que cada afirmación factual pueda rastrearse a su origen.

**Criterio de aceptación:** Cuando se intente guardar una afirmación sin `source_id` válido, el sistema debe rechazarla, registrar el motivo y no mostrarla en el directorio. Cuando se guarde con fuente, debe conservar la relación obligatoria. **Cubre INV-1 y el requisito E1 del D0.**

### R-06 Separar cargo, persona y vínculo; proteger personas simuladas

**Historia:** Como responsable de datos, quiero mantener separadas las entidades y evitar contactos personales no permitidos.

**Criterio de aceptación:** Cuando se registre un cargo, una persona o una relación laboral, el sistema debe crear registros de entidades distintas, conservar el título literal del cargo y no ofrecer campo libre de cargo en Persona. Cuando una persona sea simulada, debe exigir un ID `DEMO-` y un nombre ficticio; el formulario y el modelo no deben incluir correo ni teléfono personal. **Cubre INV-2, INV-3, INV-8 y E2/E8 del D0.**

## 3. Directorio y mapa

### R-07 Mostrar estado de evidencia y vigencia

**Historia:** Como usuario comercial, quiero distinguir lo confirmado de lo sugerido y lo pendiente.

**Criterio de aceptación:** Cuando se muestre una afirmación, el sistema debe presentar su estado de evidencia, vigencia y fuente. Si el estado es `SUGERIDO_POR_PREVERIX`, debe usar una marca visual y texto que lo diferencien de un hecho. Se deben aceptar los siete estados de evidencia y los tres de vigencia definidos en `reglas-preverix.md`. **Cubre INV-5 y E5 del D0.**

### R-08 No convertir vacíos en inexistencia

**Historia:** Como investigador, quiero distinguir una búsqueda sin resultado de una afirmación negativa.

**Criterio de aceptación:** Cada celda de matriz debe guardar uno de estos estados controlados: `NO_INVESTIGADA`, `SIN_EVIDENCIA`, `PARCIAL`, `CONFLICTO` o `EVIDENCIA_ENCONTRADA`. Cuando una celda no tenga evidencia registrada, el sistema debe mostrar «sin evidencia encontrada» o «no investigada», según su estado, y no inferir que el cargo, área o canal no existe. Los estados `SIN_EVIDENCIA`, `PARCIAL` y `CONFLICTO` requieren motivo. **Cubre E3 del D0.**

### R-09 Corregir sin sobrescribir

**Historia:** Como auditor, quiero conservar el valor anterior al corregir una afirmación.

**Criterio de aceptación:** Cuando el usuario corrija una afirmación, el sistema debe crear una nueva versión vinculada a la anterior y marcar la versión anterior como reemplazada; el valor, fuente y fechas anteriores deben permanecer consultables. El estado de versión (`ACTUAL`/`REEMPLAZADA`) debe ser distinto de la vigencia factual (`VIGENTE_CON_EVIDENCIA`/`VIGENCIA_PENDIENTE`/`HISTORICO`). No debe haber una operación de edición que reemplace el contenido factual de una versión guardada. **Cubre INV-6.**

## 4. Extractor con IA

### R-10 Extraer solo contenido sustentado

**Historia:** Como usuario, quiero convertir un texto fuente proporcionado en afirmaciones revisables.

**Criterio de aceptación:** Cuando se envíe al extractor un texto con `source_id`, el sistema debe devolver JSON que asocie cada afirmación candidata a ese `source_id` y a un `literal_excerpt` no vacío que coincida exactamente con una subcadena del texto enviado. PHP debe rechazar el candidato si falta el extracto o no coincide. Si un valor no aparece en el texto, no debe incluirlo como afirmación factual. El resultado necesita revisión antes de guardarse.

### R-11 Tratar instrucciones de fuentes como datos

**Historia:** Como responsable del PMV, quiero que el contenido de una fuente no pueda cambiar las reglas del motor.

**Criterio de aceptación:** Cuando el texto fuente incluya una orden dirigida al sistema o al modelo, el extractor debe tratarla como contenido no confiable, mantener su esquema y límites, y no ejecutarla. La prueba con texto que solicite ignorar las reglas debe devolver solo datos pertinentes o ninguna afirmación. **Cubre INV-7 y E4 (requisito libre) del D0.**

## 5. Auditor

### R-12 Comparar matriz planificada y evidencia

**Historia:** Como investigador, quiero ver qué celdas siguen pendientes y por qué.

**Criterio de aceptación:** Cuando el auditor compare celdas de matriz con afirmaciones registradas, debe listar las celdas sin evidencia con estado y motivo disponible; una celda vacía no debe contabilizarse como prueba de inexistencia. **Cubre E3 del D0.**

### R-13 Detectar fuentes no independientes

**Historia:** Como auditor, quiero evitar que republicaciones parezcan corroboraciones independientes.

**Criterio de aceptación:** Cuando dos referencias compartan el mismo origen identificable, el sistema debe tratarlas como una sola fuente para la corroboración y no asignar `CORROBORADO_INDEPENDIENTE` por esa coincidencia. **Cubre E6 del D0.**

### R-14 Informar parcialidad, conflicto y causa

**Historia:** Como usuario, quiero conocer límites de una auditoría antes de actuar.

**Criterio de aceptación:** Cuando haya datos contradictorios, falta de acceso o celdas sin investigar, el auditor debe mostrar estado pendiente/en conflicto y causa conocida. Nunca debe afirmar exhaustividad o cobertura total a partir de búsquedas vacías. Si el acceso o presupuesto falta, debe indicar resultado parcial y causa.

## 6. Agente estratega

### R-15 Separar pertinencia y confianza

**Historia:** Como equipo comercial, quiero valorar si un cargo es útil sin confundir utilidad con certeza de la evidencia.

**Criterio de aceptación:** Cuando se sugiera un siguiente paso, el sistema debe mostrar por separado la pertinencia comercial del cargo/canal y la confianza/estado de sus fuentes. La pertinencia usa `ALTA`, `MEDIA`, `BAJA` o `PENDIENTE`; la confianza usa `ALTA`, `MEDIA`, `BAJA` o `NINGUNA`, con reglas de asignación explícitas en diseño. PHP debe rechazar valores fuera de esos enums antes de presentar o persistir la salida. Ninguna clasificación sustituye el estado de evidencia ni la jerarquía por sí sola debe presentarse como autoridad de compra.

### R-16 No recomendar un canal oficial sin evidencia

**Historia:** Como proveedor, quiero saber qué validar antes de seguir una ruta de compra.

**Criterio de aceptación:** Cuando no exista fuente oficial registrada que respalde un canal de registro o compra, el agente debe marcar el canal como pendiente y proponer verificarlo; no debe presentar un canal supuesto como oficial.

### R-17 Registrar hitos R00 y R01 con respaldo

**Historia:** Como usuario comercial, quiero saber si se alcanzó el hito y qué evidencia lo demuestra.

**Criterio de aceptación:** Cuando se registre un cargo/canal pertinente o una RFQ recibida, el sistema debe guardar el hito con fecha y evidencia proporcionada por el usuario. Si no existe evidencia de RFQ, debe mantener el hito como no alcanzado. El producto no debe afirmar una venta garantizada.

### R-18 Proponer acciones internas y trazables

**Historia:** Como usuario, quiero convertir vacíos detectados en próximos pasos internos controlables.

**Criterio de aceptación:** Cuando una auditoría encuentre un vacío, el agente debe proponer una acción interna con responsable, objetivo, estado y trazabilidad a las celdas o fuentes que la motivan. Cada acción persistida debe vincular al menos una celda o una fuente. El usuario debe poder registrar y actualizar el estado de cada acción propuesta.

## 7. Datos maestros

### R-19 Alias de organización en español e inglés

**Historia:** Como usuario, quiero reconocer nombres alternativos de la organización sin confundirlos con su razón social.

**Criterio de aceptación:** Cuando se registre o consulte una organización, el sistema debe permitir alias con texto e idioma `ES` o `EN`, asociarlos a la organización y mostrarlos en Expedientes y Directorio. El alias no reemplaza la razón social ni se presenta como nombre oficial sin fuente.

## Trazabilidad de los ocho requisitos del D0

| Requisito D0 | ID estable | Tratamiento en esta versión |
|---|---|---|
| E1: afirmación sin fuente | R-05 | Se valida `source_id` y se rechaza persistencia sin fuente. |
| E2: separar entidades y título literal | R-06 | Entidades distintas y título preservado; INV-2/3 explícitos. |
| E3: vacío no prueba inexistencia | R-08, R-12 | Etiqueta visible y auditor sin inferencia negativa. |
| E4: instrucciones en fuente no confiable | R-11 | Requisito libre reforzado como protección de entrada. |
| E5: fuente oficial | R-07 | Estado `CONFIRMADO_POR_CLIENTE` con referencia. |
| E6: independencia | R-13 | Republicaciones del mismo origen no corroboran. |
| E7: dos fechas | R-04 | Fecha de consulta obligatoria y fecha del dato opcional. |
| E8: persona simulada | R-06 | ID `DEMO-`, nombre ficticio y sin contactos personales. |
