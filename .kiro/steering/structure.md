# Estructura y convenciones

## Árbol completo del repositorio

```text
Preverix-GutierrezFabio/
├── README.md                          ← Equipo, integrantes, descripción del PMV y enlaces
├── .gitignore                         ← Incluye .env y archivos de claves
├── .kiro/
│   ├── steering/
│   │   ├── product.md                 ← Qué es PREVERIX, usuario, seis componentes y fuera de alcance
│   │   ├── tech.md                    ← Stack obligatorio (PHP, MySQL, Gemini, MCP, n8n)
│   │   ├── structure.md               ← Este archivo: carpetas y convenciones
│   │   └── reglas-preverix.md         ← Seis reglas no negociables + ocho invariantes INV-1…INV-8
│   └── specs/
│       └── preverix-pmv/
│           ├── requirements.md        ← R-01…R-19 con historia de usuario y criterios EARS
│           ├── design.md              ← C4, modelo ER, contratos JSON, tabla de pantallas
│           └── tasks.md               ← T-01…T-18; plan de implementación del Día 3
└── docs/
    ├── D0.pdf                         ← Documento del Día 1
    ├── validacion.md                  ← Bloques A, B, C (5 correcciones) y D (registro de IA)
    └── adr/
        ├── ADR-001-fuente-obligatoria.md   ← INV-1: fuente obligatoria en dos capas
        └── ADR-002-historial-inmutable.md  ← INV-6: versiones sin sobrescritura
```

## Convenciones de archivos

- Mantener en español los nombres de documentos de trabajo y el contenido de interfaz.
- Identificadores estables: requisitos `R-01` a `R-19`, invariantes `INV-1` a `INV-8`, decisiones `ADR-001` y `ADR-002`.
- R-19 cubre alias ES/EN de organización; cualquier pantalla o componente que muestre nombres alternativos debe referenciar R-19.
- Diagramas de contexto y contenedores (niveles C4 1 y 2) usan Mermaid `flowchart`; el modelo ER usa `erDiagram`. Se guardan como bloques de código en `design.md`, no como imágenes pegadas.
- No versionar claves de API ni archivos `.env`; el `.gitignore` los excluye desde el Día 2.

## Convenciones de datos

- Tablas y campos en español, `snake_case`; nombres de tabla en singular mayúscula (`ORGANIZACION`, `CARGO`, `PERSONA`, etc.).
- Claves primarias: `<entidad>_id`; claves foráneas: `<entidad_referenciada>_id`; fechas en ISO 8601.
- No almacenar personas como texto libre en campos de cargo. `CARGO`, `PERSONA` y `VINCULO` son registros distintos (INV-3).
- Conservar el título original de cargo en `titulo_original`; usar `idioma_original` y `titulo_traducido` por separado (INV-2).
- Estados de evidencia y vigencia usan los valores enumerados en `reglas-preverix.md`; no inferir equivalencias por traducción (INV-5).
- Alias de organización se registran con campo `idioma` en `ES` o `EN`; nunca reemplazan la `razon_social` oficial (R-19).
- Datos simulados de personas usan identificador `DEMO-...`; el modelo no define campos de correo o teléfono personal (INV-8).
- Nombres de personas reales solo podrían incorporarse si aparecen en una fuente oficial pública del cliente; esta especificación no incorpora ninguno.
- `ACCION.responsable_nombre` es texto libre con el nombre del integrante del equipo comercial asignado; es nullable cuando no se ha asignado responsable interno.
