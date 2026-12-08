# Diseño del PMV PREVERIX

**Alcance:** un expediente de la cuenta objetivo de minería descrita en el D0. Las búsquedas no se ejecutan como parte de esta especificación. Los ejemplos con prefijo `DEMO-` o `SRC-DEMO-` son datos demostrativos, no hallazgos sobre Minera Las Bambas.

## Arquitectura C4

### Nivel 1 - Contexto

```mermaid
flowchart LR
    U["👤 Equipo comercial\ndel proveedor"]
    S["🌐 Fuentes oficiales\npúblicas"]
    P["🖥️ PREVERIX\nexpediente · R00/R01"]
    G["⚙️ API de Gemini\nextracción JSON"]

    S -- "Enlaces y textos\nque el usuario registra" --> P
    U -- "Registra expediente\ny aporta texto fuente" --> P
    P -- "Texto fuente con\ninstrucciones de extracción" --> G
    G -- "Afirmaciones candidatas\nestructuradas" --> P
    P -- "Muestra fuente,\nincertidumbre y pasos internos" --> U
```

### Nivel 2 - Contenedores

```mermaid
flowchart TD
    U["👤 Equipo comercial"]

    subgraph SIS ["Sistema PREVERIX"]
        direction LR
        PHP["🖥️ Aplicación web\nPHP + HTML/CSS/JS"]
        N8N["⚙️ n8n\norquestador"]
        MCP["🔒 Servidor MCP\nPython · solo lectura"]
        DB[("🗄️ MySQL")]
    end

    GEM["⚙️ API de Gemini\nJSON estructurado"]

    U -->|HTTP local| PHP
    PHP -->|"CRUD validado\núnica vía de escritura"| DB
    PHP -->|"Solicitud de extracción,\nauditoría o plan"| N8N
    N8N -->|"Solo herramientas\nde consulta"| MCP
    MCP -->|"SELECT sobre\nvistas permitidas"| DB
    N8N -->|"Texto fuente no confiable\ny esquema"| GEM
    GEM -->|"JSON candidato;\nno persistir directamente"| N8N
    N8N -->|"Resultado validado\npor esquema"| PHP
    PHP -->|"Presenta para revisión;\nguarda solo tras aceptación"| DB
```

**Límites:** MCP no expone `INSERT`, `UPDATE`, `DELETE`, SQL arbitrario ni herramientas que contacten personas. El resultado de Gemini nunca escribe directamente a MySQL; PHP valida el JSON, muestra procedencia y requiere aceptación antes de crear una afirmación. n8n orquesta, pero no es autoridad de persistencia.

## Modelo de datos

### Diagrama entidad-relación

```mermaid
erDiagram
    ORGANIZACION ||--o{ SEDE : tiene
    ORGANIZACION ||--o{ ALIAS_ORGANIZACION : identifica
    ORGANIZACION ||--o{ CARGO : organiza
    SEDE o|--o{ CARGO : ubica
    PERSONA ||--o{ VINCULO : participa
    ORGANIZACION ||--o{ VINCULO : emplea
    CARGO o|--o{ VINCULO : ocupa
    FUENTE ||--o{ AFIRMACION : respalda
    EXPEDIENTE ||--o{ CELDA_MATRIZ : planifica
    EXPEDIENTE ||--o{ ACCION : contiene
    CARGO o|--o{ ACCION : objetivo
    CELDA_MATRIZ o|--o{ ACCION : motiva
    AFIRMACION o|--o| AFIRMACION : reemplaza

    ORGANIZACION {
        int organizacion_id PK
        string razon_social
        string nombre_comercial
        string dominio_oficial
    }
    ALIAS_ORGANIZACION {
        int alias_id PK
        int organizacion_id FK
        string alias_texto
        string idioma
    }
    SEDE {
        int sede_id PK
        int organizacion_id FK
        string nombre
        string ubicacion_publicada
    }
    CARGO {
        int cargo_id PK
        string codigo UK
        boolean es_simulado
        int organizacion_id FK
        int sede_id FK
        string titulo_original
        string idioma_original
        string titulo_traducido
        string familia_funcional
        string nivel
    }
    PERSONA {
        int persona_id PK
        string identificador
        string nombre_mostrado
        boolean es_simulada
    }
    VINCULO {
        int vinculo_id PK
        int persona_id FK
        int organizacion_id FK
        int cargo_id FK
        date fecha_inicio
        date fecha_fin
    }
    FUENTE {
        int fuente_id PK
        string tipo
        string referencia
        string autor
        string seccion
        boolean es_simulada
        date fecha_dato
        datetime fecha_consulta
        string origen_canonico
    }
    AFIRMACION {
        int afirmacion_id PK
        string sujeto_tipo
        int sujeto_id
        string atributo
        string valor
        int fuente_id FK
        string estado_evidencia
        string estado_vigencia
        int version
        int sustituye_a_id FK
        string estado_version
        datetime creada_en
    }
    EXPEDIENTE {
        int expediente_id PK
        int organizacion_id FK
        string pais
        string oferta
        string ruta
        string objetivo
        string profundidad
        string modo
        string formato_reporte
    }
    CELDA_MATRIZ {
        int celda_id PK
        int expediente_id FK
        string familia
        string nivel
        boolean aplicable
        string prioridad
        string estado_investigacion
        string motivo_vacio
    }
    ACCION {
        int accion_id PK
        int expediente_id FK
        int cargo_id FK
        string responsable_nombre
        string paso
        string canal
        string estado
        date fecha_objetivo
        int fuente_id FK
        int celda_id FK
    }
```

`sujeto_tipo` + `sujeto_id` es una referencia polimórfica para los tipos de sujeto previstos; el servicio de dominio valida que el ID exista en la tabla correspondiente dentro de la misma transacción. `AFIRMACION.fuente_id` es una FK obligatoria. `origen_canonico` permite detectar republicaciones que no son fuentes independientes.

La autoridad de compra no se infiere desde el nivel del cargo. Si se documenta, se conserva como afirmación separada con evidencia asociada; no es un atributo automático del cargo.

### Restricciones concretas de persistencia

| Invariante | Elemento del diseño que lo hace cumplir |
|---|---|
| INV-1 | `AFIRMACION.fuente_id NOT NULL` + FK a `FUENTE`; PHP valida antes de insertar y la BD rechaza nulos/referencias inexistentes. |
| INV-2 | `CARGO.titulo_original`, `idioma_original` y `titulo_traducido` son campos separados; no normalizar ni traducir el original. |
| INV-3 | Tablas `CARGO`, `PERSONA` y `VINCULO` distintas; `VINCULO.cargo_id` es nullable; no hay columna cargo en `PERSONA`. |
| INV-4 | `FUENTE.fecha_consulta NOT NULL`; `FUENTE.fecha_dato` nullable; UI y exportación muestran ambas por separado. |
| INV-5 | Enumeraciones cerradas de estado para `AFIRMACION`; el valor `SUGERIDO_POR_PREVERIX` tiene etiqueta y estilo de sugerencia; vigencia usa enum distinto. |
| INV-6 | Afirmación versionada: clave lógica + `version` única, `sustituye_a_id`; nueva versión se inserta y anterior cambia solo a `REEMPLAZADA` en `estado_version`; `estado_vigencia` registra por separado vigencia factual. Contenido factual no editable tras guardar. |
| INV-7 | Plantilla de extracción delimita el texto como dato no confiable; Gemini recibe esquema fijo; MCP solo lectura; prueba de inyección. |
| INV-8 | Si una persona o cargo es simulado, `PERSONA.identificador` o `CARGO.codigo` debe empezar `DEMO-`; si una fuente es simulada, `FUENTE.referencia` debe empezar `DEMO-`. PHP valida y MySQL rechaza identificadores simulados sin el prefijo. El formulario y las tablas no tienen campos de correo/teléfono personal. |

La celda de matriz usa estados cerrados `NO_INVESTIGADA`, `SIN_EVIDENCIA`, `PARCIAL`, `CONFLICTO` y `EVIDENCIA_ENCONTRADA`. Los estados `SIN_EVIDENCIA`, `PARCIAL` y `CONFLICTO` requieren un motivo; `NO_INVESTIGADA` no implica inexistencia de cargos o canales.

Cada acción debe enlazar al menos una `FUENTE` o una `CELDA_MATRIZ` motivadora. `ACCION.celda_id` añade esta trazabilidad sin crear una entidad adicional ni cambiar el conteo de once tablas.

`ACCION.estado` admite `PENDIENTE`, `EN_CURSO`, `COMPLETADA` o `BLOQUEADA`; la base rechaza estados fuera del conjunto y acciones que no tengan celda ni fuente motivadora.

Estados de evidencia permitidos: `CONFIRMADO_POR_CLIENTE`, `DECLARADO_POR_PROFESIONAL`, `CORROBORADO_INDEPENDIENTE`, `REPORTADO_POR_TERCERO`, `SUGERIDO_POR_PREVERIX`, `PENDIENTE_O_EN_CONFLICTO`, `VALIDADO_POR_USUARIO`. Estados de vigencia: `VIGENTE_CON_EVIDENCIA`, `VIGENCIA_PENDIENTE`, `HISTORICO`.

Estados de versión: `ACTUAL`, `REEMPLAZADA`. No se deben reutilizar como estados de vigencia. Reglas de asignación del agente estratega (decisiones de equipo, no hechos del cliente): `commercial_relevance` admite `ALTA`, `MEDIA`, `BAJA`, `PENDIENTE`: ALTA si el cargo/canal está directamente relacionado con el objetivo del expediente; MEDIA si la relación es adyacente y requiere validación; BAJA si la revisión documenta que no se relaciona; PENDIENTE si faltan datos para clasificar. `evidence_confidence` admite `ALTA`, `MEDIA`, `BAJA`, `NINGUNA`: ALTA requiere evidencia vigente confirmada o corroboración independiente; MEDIA, una declaración profesional o reporte de tercero con fuente vigente; BAJA, una sugerencia o vigencia pendiente; NINGUNA, ausencia de fuente o conflicto no resuelto. Esta escala es resumen orientativo y no reemplaza `evidence_status`, ni infiere autoridad de compra.

## Contratos de los tres componentes de IA

Todos los ejemplos son demostrativos. Entrada del usuario se valida antes de procesar; salida se valida con esquema y se muestra para revisión. JSON malformado, IDs desconocidos o campos fuera del esquema se rechazan.

### Extractor

**Entrada JSON**

```json
{
  "source_id": "SRC-DEMO-01",
  "text": "Ejemplo ficticio: el cargo indicado es 'Coordinador de Abastecimiento'.",
  "schema_version": "claim-v1"
}
```

**Salida JSON**

```json
{
  "source_id": "SRC-DEMO-01",
  "claims": [
    {
      "subject_type": "cargo",
      "subject_id": "CARGO-DEMO-01",
      "attribute": "titulo_original",
      "value": "Coordinador de Abastecimiento",
      "literal_excerpt": "el cargo indicado es 'Coordinador de Abastecimiento'",
      "evidence_status": "SUGERIDO_POR_PREVERIX",
      "validity_status": "VIGENCIA_PENDIENTE"
    }
  ]
}
```

`subject_id` debe existir o ser asignado tras revisión; el estado sugerido no equivale a hecho confirmado. `literal_excerpt` es obligatorio, no vacío y debe coincidir exactamente con una subcadena de `text`; PHP verifica la coincidencia exacta antes de presentar el candidato. Fuente y extracto literal se conservan.

### Auditor

**Entrada JSON**

```json
{
  "expediente_id": "EXP-DEMO-01",
  "matrix_cells": [
    {"cell_id": "CELL-DEMO-01", "family": "compras de bienes", "level": "profesional", "research_status": "NO_INVESTIGADA", "reason": "pendiente"}
  ],
  "claims": []
}
```

**Salida JSON**

```json
{
  "expediente_id": "EXP-DEMO-01",
  "coverage_status": "PARCIAL",
  "is_exhaustive": false,
  "gaps": [
    {"cell_id": "CELL-DEMO-01", "status": "NO_INVESTIGADA", "reason": "pendiente", "corrective_task": "Definir si se investigará esta celda."}
  ]
}
```

### Agente estratega

**Entrada JSON**

```json
{
  "expediente_id": "EXP-DEMO-01",
  "next_milestone": "R01",
  "data_source": "mcp-readonly",
  "official_channels": [],
  "evidence_claim_ids": []
}
```

**Salida JSON**

```json
{
  "expediente_id": "EXP-DEMO-01",
  "status": "BLOQUEADO_POR_EVIDENCIA_PENDIENTE",
  "steps": [
    {
      "action": "Verificar en una fuente oficial el canal de registro o compra antes de recomendar una ruta.",
      "role_id": null,
      "responsible_name": null,
      "channel": null,
      "target_date": null,
      "commercial_relevance": "PENDIENTE",
      "evidence_confidence": "NINGUNA",
      "source_ids": [],
      "rfq_received": false
    }
  ]
}
```

El ejemplo no presenta cargo, canal o RFQ de Minera Las Bambas como hecho; explicita el vacío y su siguiente validación. `data_source: "mcp-readonly"` indica que los datos del directorio (cargos, vínculos, afirmaciones) llegan al agente a través del servidor MCP de solo lectura. `role_id` referencia el cargo del directorio como destino de la acción; `responsible_name` es el nombre del integrante del equipo comercial asignado (texto libre, nulo si no asignado); `target_date` es la fecha objetivo de la acción, nula si no definida aún.

## Pantallas del PMV

| Pantalla | Propósito | Requisitos atendidos |
|---|---|---|
| Expedientes | Crear/abrir expediente, oferta, ruta y tres decisiones de trabajo; registrar alias ES/EN vinculados a la organización. | R-01, R-02, R-19 |
| Fuentes | Registrar enlace/documento, autor, sección, fecha del dato y consulta; adjuntar texto para extracción. | R-04, R-05, R-10 |
| Matriz de investigación | Ver las nueve celdas familia × nivel, prioridad y estado investigado/no investigado. | R-08, R-12, R-14 |
| Directorio y mapa | Consultar cargos/funciones, vínculos, afirmaciones, fuentes, estados y fechas; mostrar alias ES/EN sin sustituir el nombre oficial. | R-06, R-07, R-08, R-09, R-19 |
| Revisión y auditoría | Revisar salida JSON del extractor, conflictos, vacíos y causas antes de guardar. | R-05, R-10, R-11, R-12, R-13, R-14 |
| Plan R01 y reporte | Ver pasos, pertinencia, confianza por separado, hitos y exportar PDF. | R-03, R-15, R-16, R-17, R-18 |

## Enmienda del Día 4 (2026-12-07)

`AFIRMACION` conserva `texto_literal`, `idioma`, `traduccion_es` y `es_inferencia` para sustentar la verificación del extractor y mantener original/traducción separados. Se agrega `DESCARTE_EXTRACCION`, con FK obligatoria a fuente, afirmación propuesta, regla y motivo. Las fuentes simuladas siguen requiriendo referencias `DEMO-`; los cargos creados por extracción simulada reciben código `DEMO-IA-` y valores estructurales neutrales “Por clasificar” cuando familia/nivel no aparecen en la fuente. El trigger de historial compara también los nuevos campos.