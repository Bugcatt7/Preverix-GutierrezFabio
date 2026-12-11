# Acta de aceptación del PMV PREVERIX · versión 1.0

**Responsable individual:** Fabio Gutiérrez Arcibia

**Fecha:** [COMPLETAR TRAS PRUEBAS FINALES]
**Versión GitHub:** pendiente de crear después de cerrar evidencias
**URL desplegada:** pendiente; ver `docs/despliegue-dia6.md`.

> Regla de honestidad: cada “cumple” debe enlazar evidencia reproducible. Mantén “parcial” o “pendiente” cuando el video, despliegue o prueba aún no exista.

## 1. Componentes del PMV

| Componente | Estado | Evidencia |
|---|---|---|
| Base de evidencia | Parcial | Esquema/seed `database/schema.sql`, `database/seed.sql`; faltan comprobaciones finales del Día 6. |
| Extractor Día 4 | Parcial | `app/day4.php`, prompt `prompts/extractor_v2.md`; prueba real F2 aún pendiente. |
| Verificador | Parcial | `tests/VerificadorTest.php`; 8 pruebas unitarias locales preparadas, requieren F1 para veredicto final. |
| Auditor y mapa | Parcial | `app/day5.php`, `public/auditoria.php`, `tests/AuditorTest.php`. |
| Agente R01 y reporte | Parcial | `prompts/estratega_v2.md`, `public/reporte-r01.php`, `docs/reporte-r01.pdf`; prueba F5 y revisión de video pendientes. |
| Flujo n8n | Parcial | `n8n/flujo_auditoria.json`, `docs/pruebas-dia5.md`; debe repetirse dentro del recorrido final si se incluye. |

## 2. Invariantes INV‑1 a INV‑8

Completar el estado después de enlazar cada prueba Día 6. Referencia de especificación: `docs/validacion.md`.

| Invariante | Cumple/parcial/no cumple | Implementación | Evidencia Día 6 |
|---|---|---|---|
| INV‑1 · fuente obligatoria | Parcial | `AFIRMACION.fuente_id` NOT NULL y FK | [añadir prueba] |
| INV‑2 · título literal/traducción | Parcial | `CARGO` y `AFIRMACION` | [añadir prueba] |
| INV‑3 · cargo/persona/vínculo separados | Parcial | tablas `CARGO`, `PERSONA`, `VINCULO` | [añadir prueba] |
| INV‑4 · fecha del dato/consulta | Parcial | tabla `FUENTE` | [añadir prueba] |
| INV‑5 · evidencia/vigencia separadas | Parcial | enums y `d5_classify_cell` | `tests/VerificadorTest.php`, `tests/AuditorTest.php` |
| INV‑6 · historial inmutable | Parcial | trigger de versiones `AFIRMACION` | [añadir prueba] |
| INV‑7 · prompt injection/solo lectura | Pendiente | delimitación de fuente y MCP SELECT | `docs/seguridad.md`, completar ATQ |
| INV‑8 · personas DEMO/no contacto | Parcial | código/nombre simulado; sin email/teléfono | [añadir prueba] |

## 3. Requisitos del D0

Rellenar con los ocho E1–E8 de `docs/validacion.md`; no marcar “cumple” sin resultado del Día 6.

| Req. D0 | Estado | Evidencia concreta |
|---|---|---|
| E1 · fuente obligatoria | Parcial | [enlazar] |
| E2 · sujetos separados/título literal | Parcial | [enlazar] |
| E3 · vacío no demuestra inexistencia | Parcial | `tests/AuditorTest.php` |
| E4 · instrucciones en fuentes no confiables | Pendiente | `tests/ataques/`, completar F2 |
| E5 · confirmado por cliente | Parcial | [enlazar] |
| E6 · no confundir republicaciones | Parcial | [enlazar] |
| E7 · fechas distintas | Parcial | [enlazar] |
| E8 · datos personales DEMO | Parcial | [enlazar] |

## 4. Cierre y reflexión individual

### Pendientes para v2

[COMPLETAR POR FABIO tras F1–F5.]

### Lecciones aprendidas

[COMPLETAR POR FABIO.]

### Reflexión individual (150–250 palabras, escrita por Fabio sin IA)

[ESCRIBE aquí qué decisión técnica tomaste, por qué y qué harías distinto. No publiques el acta como completa hasta reemplazar este espacio.]
