# Bitácora del Día 4 · Motor de IA

## Implementación

- `public/extraer.php` ofrece la pantalla del extractor y presenta afirmaciones aceptadas, descartes e instrucciones detectadas.
- `app/day4.php` llama a Gemini con salida JSON, valida el esquema y aplica las reglas VR-1 a VR-8 antes de guardar.
- `prompts/extractor_v1.md` conserva la versión inicial. `prompts/extractor_v2.md` es la versión activa y define el esquema sin pedir estados de evidencia ni vigencia.
- `database/day4-migration.sql` amplía el esquema del Día 3; `database/day4-fixtures.sql` añade tres fuentes simuladas; `database/day4-idempotency.sql` permite migrar bases que ya aplicaron una versión anterior del cambio.
- La tabla `DESCARTE_EXTRACCION` conserva fuente, regla y motivo. `EXTRACCION_PROCESADA` impide guardar dos veces la misma fuente y texto.
- `mcp/servidor.py` publica `buscar_cargos` y `ver_afirmaciones`. El servidor solo consulta; además, la cuenta SQL dedicada tiene permiso `SELECT` únicamente en `preverix.*`.

## Reglas del verificador

| Regla | Implementación |
|---|---|
| VR-1 Esquema y un reintento | `app/day4.php` · `d4_schema_valid`, `d4_extract` |
| VR-2 Literalidad | `app/day4.php` · `d4_verify_and_store` |
| VR-3 Inferencia / título no literal | `app/day4.php` · `d4_verify_and_store` |
| VR-4 Estado por tipo de fuente y vigencia por fecha del dato | `app/day4.php` · `d4_verify_and_store` |
| VR-5 Experiencia y vacante | `app/day4.php` · `d4_verify_and_store`, `d4_create_vacant_cargo` |
| VR-6 Instrucción incrustada | `app/day4.php` · `d4_verify_and_store` |
| VR-7 Idempotencia | `app/day4.php` · `d4_verify_and_store` |
| VR-8 Registro de descartes | `DESCARTE_EXTRACCION` |

## Uso de IA

- Se redactó los borradores v1 y v2 del prompt para el trabajo individual. La v2 reorganiza prioridades, aclara patrones de extracción y mantiene el esquema obligatorio.
- Gemini se usó para las pruebas con `gemini-3.5-flash-lite`. Durante la preparación, `gemini-3.8-flash` devolvió HTTP 503 y `gemini-3.6-flash` agotó el tiempo de espera; por eso se usó el modelo alternativo configurado. La clave vive solo en `.env` local, excluido de Git.
- No se registran prompts o usos adicionales no realizados.

## Decisiones de implementación

- La migración agrega `texto_literal`, `idioma`, `traduccion_es` y `es_inferencia` a `AFIRMACION`, y crea las tablas de descartes e idempotencia.
- Los cargos sintéticos creados por extracción usan código `DEMO-IA-…`; familia y nivel quedan como “Por clasificar” si la fuente no los aporta. No se incorporan campos de contacto personal.
- Para varias funciones o experiencias del mismo sujeto sin colisión con la unicidad de versiones del Día 3, se usa una clave de atributo determinista basada en el valor; se preservan el texto y la fuente originales.

## Entorno y pruebas (2026-12-08)

- XAMPP se reparó después de detectar otro MariaDB ocupando 3306 y una inconsistencia de puerto del panel. Se mantuvo el servicio independiente en 3306 y se configuró XAMPP en 3307. Antes de recuperar Aria se guardó una copia completa de `C:\xampp\mysql\data`; después se verificaron las tablas reparadas.
- Se aplicaron la migración y las fuentes simuladas. Las pruebas E1–E4 aceptaron los resultados esperados; E3 detectó una instrucción incrustada y descartó su afirmación candidata por VR-6; E4 no duplicó registros.
- Para que E5 tenga un resultado demostrable, los fixtures incluyen `DEMO-MCP-CARGO-01`, cargo ficticio de la familia Contratos sin titular. Está marcado como simulado y no representa un hallazgo real.
- La v2 se comprobó después con Gemini en modo sin escritura: los textos A, B y C produjeron 5, 2 y 6 propuestas, respectivamente; C reportó una instrucción. Las ejecuciones E1–E4 registradas arriba corresponden a la integración previa con v1.
- E5 confirmó las dos herramientas MCP y la denegación de INSERT con la cuenta dedicada (error 1142). El detalle observado está en `docs/pruebas-dia4.md`.
