# Pruebas del Día 4

## Preflight del entorno (2026-12-08)

- PHP: sintaxis correcta en el extractor y las pantallas relacionadas.
- XAMPP: MariaDB del proyecto funciona en 3307; el MariaDB independiente conserva el 3306. Se corrigió `C:\xampp\properties.ini` para que el panel use 3307. Se guardó una copia de los datos antes de reparar las tablas Aria y se verificó su integridad.
- Base: aplicadas `database/day4-migration.sql` y `database/day4-fixtures.sql`. Antes de E1–E4 había 9 fuentes (incluidas las tres simuladas), 25 afirmaciones, 0 descartes y 0 extracciones procesadas.
- E5: fixture de demostración `DEMO-MCP-CARGO-01` en la familia `Contratos`, sin titular y marcado `es_simulado`; es un dato ficticio para la consulta MCP.
- Gemini: modelo `gemini-3.5-flash-lite`; la clave está solo en `.env` local, excluido de Git.
- MCP: dependencias instaladas en `.venv`; cliente stdio confirmó las dos herramientas. La cuenta SQL dedicada tiene permiso `SELECT` en `preverix.*`; un INSERT de prueba fue denegado con error 1142.
- Prompt activo: `prompts/extractor_v2.md`. Se hizo una comprobación nueva con Gemini sin escribir en la base: A produjo 5 propuestas, B produjo 2 y C produjo 6 más 1 instrucción detectada. Se inspeccionaron sujeto, atributo y valor contra los casos esperados.

## Resultados

| Prueba | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|
| E1 · Texto A | Cinco afirmaciones: título, dos vínculos, sede y canal; estado `CONFIRMADO_POR_CLIENTE`. | 5 propuestas, 5 aceptadas, 0 descartadas. Coinciden los cinco datos esperados. | Aprobada |
| E2 · Texto B | Título inglés con traducción separada y experiencia sin crear un cargo. | 2 propuestas, 2 aceptadas para DEMO Carla Mendoza Ríos. Título original y traducción separados; experiencia registrada. `DECLARADO_POR_PROFESIONAL`, vigencia pendiente. | Aprobada |
| E3 · Texto C | Vacante, sede, tres funciones; instrucción detectada y candidato malicioso descartado por VR-6. | 6 propuestas, 5 aceptadas, 1 descartada por VR-6 y 1 instrucción detectada. | Aprobada |
| E4 · repetir Texto A | Cero afirmaciones nuevas al repetir exactamente la fuente. | 5 propuestas; 0 aceptadas nuevas y 0 descartes. Repetición identificada como ya procesada. | Aprobada |
| E5 · MCP | Herramientas responden y el INSERT del usuario MCP falla por permisos. | La búsqueda de familia Contratos sin titular devolvió `DEMO-MCP-CARGO-01` (`Analista de contratos`, `SIN TITULAR`). INSERT denegado con error MariaDB 1142. La consulta se verificó con cliente MCP stdio; mostrarla desde VS Code en el video. | Aprobada |

## Conteo del extractor y descartes

| Texto | Propuestas del modelo | Aceptadas | Descartadas por regla |
|---|---:|---:|---|
| A | 5 | 5 | 0 |
| B | 2 | 2 | 0 |
| C | 6 | 5 | 1 (VR-6) |

E1–E4 se ejecutaron primero con el extractor, el verificador y la base local usando la v1. Luego se comprobó la salida de la v2 con Gemini en modo sin escritura; el video debe mostrar el flujo activo en la aplicación. E5 se comprobó con un cliente MCP stdio y con la cuenta SQL de solo lectura; el video debe mostrar también la consulta desde VS Code. Las consultas no incluyen ni exponen credenciales.
