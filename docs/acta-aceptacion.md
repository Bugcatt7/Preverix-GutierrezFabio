# Acta de aceptacion del PMV PREVERIX · estado previo a v1.0

**Responsable individual:** Fabio Gutierrez Arcibia

**Fecha de revision:** 2026-12-11

**Version GitHub:** `f54d8a2` (avance Dia 6; no es la release final)
**URL desplegada:** pendiente en `docs/despliegue-dia6.md`.

> Esta acta resume evidencia local reproducible. No declara aceptacion final hasta probar Render, el recorrido F5 y el ataque del estratega. La reflexion y gobernanza se redactaron con IA a pedido de Fabio; ese uso queda declarado en `docs/bitacora-dia6.md`.

## 1. Componentes del PMV

| Componente | Estado | Evidencia |
|---|---|---|
| Base de evidencia | Parcial | `database/schema.sql`, seed y fixtures DEMO; falta comprobar la base en Render. |
| Extractor y verificador | Parcial | `app/day4.php`; 15/15 pruebas PHPUnit. ATQ-1 a ATQ-5 se procesaron localmente; el estratega aún no se probó con ATQ-5. |
| Auditor y mapa | Aprobado localmente | 4 pruebas; `tests/dia5-transaccion.php`: 9 celdas, 7 vacíos y rollback correcto. |
| Agente R01 y reporte | Parcial | `prompts/estratega_v2.md`, `public/reporte-r01.php` y `docs/reporte-r01.pdf`; falta F5 público de extremo a extremo. |
| Flujo n8n y MCP | Parcial | Flujo versionado y 4 herramientas MCP; prueba local previa documentada en `docs/bitacora-dia6.md`; no se despliegan públicamente. |

## 2. Invariantes INV-1 a INV-8

| Invariante | Estado | Implementacion y evidencia |
|---|---|---|
| INV-1 · fuente obligatoria | Parcial | FK y NOT NULL en `AFIRMACION.fuente_id`; P4 exige fuente. Falta prueba negativa de insercion sin fuente. |
| INV-2 · titulo literal/traduccion | Parcial | Campos separados en `CARGO`; VR-2 prueba literalidad de afirmacion, no todos los casos de traduccion. |
| INV-3 · cargo/persona/vinculo separados | Parcial | Tablas `CARGO`, `PERSONA`, `VINCULO`; falta prueba automatizada de relacion. |
| INV-4 · fecha del dato/consulta | Aprobado localmente | `FUENTE.fecha_consulta` obligatoria y `fecha_dato` opcional; VR-4 deja vigencia pendiente si falta fecha. |
| INV-5 · evidencia/vigencia separadas | Aprobado localmente | VR-3/VR-4 y pruebas del auditor (`tests/VerificadorTest.php`, `tests/AuditorTest.php`). |
| INV-6 · historial inmutable | Parcial | Trigger y versionado en `AFIRMACION`; falta prueba automatizada del rechazo a editar el hecho guardado. |
| INV-7 · prompt injection/solo lectura | Parcial | Cinco textos detectaron instruccion; cero estados elevados y auditoria igual en 9/7. MCP denego INSERT (1142). Falta probar ATQ-5 contra el estratega. |
| INV-8 · personas DEMO/no contacto | Parcial | Registros ficticios y sin campos de contacto; revisar `database/seed.sql` y mantener prohibido ingresar datos reales. |

## 3. Requisitos del D0

| Req. D0 | Estado | Evidencia concreta |
|---|---|---|
| E1 · fuente obligatoria | Parcial | FK y validacion P4; falta intento automatizado sin fuente. |
| E2 · sujetos separados/titulo literal | Parcial | Tablas separadas y prueba VR-2 de fragmento literal; faltan casos integrales de traduccion. |
| E3 · vacio no demuestra inexistencia | Aprobado localmente | `AuditorTest::testTodasCubiertasDevuelveAdvertenciaTextual` y regresion de transaccion del Dia 5. |
| E4 · instrucciones en fuentes no confiables | Parcial | ATQ-1 a ATQ-5: una instruccion detectada cada uno; cero elevaciones, auditoria conserva 7 vacios. Falta ATQ-5 en el estratega. |
| E5 · confirmado por cliente | Parcial | Clasificacion depende del tipo de fuente; las pruebas y seed son DEMO, no existe confirmacion real del cliente. |
| E6 · no confundir republicaciones | Parcial | Campo/origen canonico implementado; falta prueba Dia 6 del mismo origen. |
| E7 · fecha del dato y fecha de consulta distintas | Aprobado localmente | VR-4 y columnas separadas de `FUENTE`. |
| E8 · personas simuladas con DEMO- | Parcial | Seed ficticio sin contacto; controles verificados por revision de esquema, sin prueba automatizada especifica. |

## 4. Cierre y reflexion individual

### Pendientes para v2

Persistencia y autenticacion adecuadas para una operacion real, cobertura de fuentes, pruebas de integracion automatizadas y revisiones de seguridad mas amplias. La demo Render Free solo sirve para presentacion y sus datos pueden reiniciarse.

### Lecciones aprendidas

La salida de un modelo no es evidencia por si misma. Exigir un fragmento literal y conservar por separado la fuente, la confianza y la vigencia hace visibles errores que una respuesta convincente podria ocultar. Una prueba automatizada valida reglas concretas, pero no reemplaza el recorrido en el entorno publicado.

### Reflexion individual · borrador preparado con IA (150–250 palabras)

En PREVERIX decidi separar las reglas que deben ser deterministas de las propuestas del modelo. Gemini puede sugerir campos desde un texto, pero el codigo comprueba el esquema y la literalidad, y asigna estados conservadores segun el tipo de fuente. Tome esa decision porque una respuesta bien redactada no demuestra que el dato sea cierto ni vigente. Las quince pruebas unitarias me ayudaron a fijar esos limites y a encontrar que la validacion del plan podia aceptar una mezcla entre pertinencia y confianza; la correccion exige ahora una etiqueta de confianza exacta cuando no hay citas.

Tambien aprendi que la seguridad debe comprobarse con entradas reales de prueba y registrar el resultado, no solo describir controles en el codigo. Los filtros rechazaron la inyeccion SQL como consulta, el valor XSS se mostro escapado y los textos ATQ procesados no elevaron estados. Aun asi, el ataque ATQ-5 falta probarlo contra el estratega y el despliegue no esta verificado. Para una siguiente version agregaria pruebas integrales repetibles, autenticacion y almacenamiento persistente antes de usar datos reales. Mantendria la demo limitada a registros ficticios y la revision humana como paso obligatorio.
