# Estructura y convenciones

## Carpetas del reto

```text
Preverix-GutierrezFabio/
├── README.md
├── .gitignore
├── .kiro/
│   ├── steering/
│   └── specs/preverix-pmv/
└── docs/
    └── adr/
```

## Convenciones de archivos

- Mantener en español los nombres de documentos de trabajo y el contenido de interfaz.
- Mantener los identificadores de requisitos `R-01` a `R-18`, invariantes `INV-1` a `INV-8` y decisiones `ADR-001`, `ADR-002` estables.
- Diagramas Mermaid se guardan como bloques de código en `design.md`, no como imágenes pegadas.

## Convenciones de datos

- Tablas y campos en español, `snake_case`; tablas en plural.
- Claves primarias: `id`; claves foráneas: `<entidad>_id`; fechas ISO 8601.
- No almacenar personas como texto libre en campos de cargo. Cargo, persona y vínculo son registros distintos.
- Conservar el título original de cargo en `titulo_original`; usar `idioma_original` y `titulo_traducido` por separado.
- Estados de evidencia y vigencia usan los valores enumerados en `design.md`; no inferir equivalencias por traducción.
- Datos simulados de personas usan identificador `DEMO-...`; el modelo no define campos de correo o teléfono personal.
- Nombres de personas reales solo podrían incorporarse si aparecen en una fuente oficial pública del cliente; esta especificación no incorpora ninguno.
