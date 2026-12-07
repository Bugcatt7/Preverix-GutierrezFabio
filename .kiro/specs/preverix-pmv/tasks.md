# Lista de tareas propuesta para el Día 3

Estas tareas se derivan de `requirements.md` y `design.md`. Son un plan; **no se ejecuta ninguna en la entrega del Día 2**.

## Estado de implementación

Las casillas marcadas indican trabajo implementado; las verificaciones en vivo se indican por separado. P1 y V1–V5 se ejecutaron en una copia local aislada; el resto de tareas parciales o pendientes se detalla en `docs/bitacora-dia3.md`.

## Preparación

- [x] T-01 Crear el proyecto PHP sobre XAMPP y una página de salud local (`public/health.php`).
- [x] T-02 Crear base MySQL y migración inicial para las once entidades del modelo.
- [x] T-03 Añadir claves foráneas, restricciones de fuente obligatoria, enums y unicidad de versiones.

## Expediente y persistencia

- [x] T-04 Implementar alta/consulta/edición permitida del expediente y persistir sus tres decisiones (R-01, R-02).
- [ ] T-05 Interfaz de datos maestros retirada del alcance visible del Día 3; los registros semilla y las tablas se conservan para las cuatro pantallas principales y los datos mínimos del Documento 3.
- [x] T-06 Implementar fuentes con fecha de consulta obligatoria y fecha de dato opcional (R-04).
- [x] T-07 Implementar afirmaciones con fuente obligatoria, estados controlados y versiones de solo anexado (R-05, R-07, R-09). `literal_excerpt` y su validación PHP corresponden al extractor del Día 4 (R-10), aún no implementado.
- [ ] T-07b Interfaz de acciones retirada del alcance visible del Día 3; las seis acciones semilla y su esquema se conservan porque el Documento 3 exige esos datos.

## Pantallas núcleo

- [x] T-08 Construir formularios de fuentes y expediente con PHP, HTML, CSS y JavaScript sin frameworks; expediente permite alta/edición y fuentes permite alta.
- [ ] T-09 Interfaz de matriz retirada del alcance visible del Día 3; las nueve celdas semilla se conservan porque el Documento 3 exige esos datos.
- [x] T-10 Construir directorio con citas, estados de evidencia, vigencia y título original/traducción separados (R-06–R-09).
- [ ] T-11 Añadir revisión humana de afirmaciones candidatas del extractor antes de persistirlas (R-05, R-10, R-11; pendiente para el flujo IA del Día 4).

## IA y reporte

Las tareas T-12–T-15 pertenecen a la fase de IA y reporte, fuera del alcance de la aplicación núcleo del Día 3.

- [ ] T-12 Crear esquemas JSON y validación para extractor, auditor y estratega, incluidos enums cerrados (R-10–R-18).
- [ ] T-13 Exponer por MCP solo consultas nombradas de lectura; no incluir operaciones de escritura.
- [ ] T-14 Configurar n8n para orquestar solicitudes y Gemini mediante clave local no versionada.
- [ ] T-15 Exportar PDF que indique fuentes, fecha de dato/consulta, estados, vacíos y acciones (R-03).
- [ ] T-16 Completar la revisión de los ocho invariantes con datos sintéticos; la prueba de inyección queda pendiente hasta integrar extractor (INV-7/R-11).

## Aceptación

- [x] T-17 Verificar en local P1 y V1–V5: ruta obligatoria, fuente obligatoria, títulos separados, relaciones faltantes, versionado y estados de evidencia.
- [x] T-18 Revisar el flujo expediente → matriz → directorio → auditor → plan/reporte y documentar bloqueos actuales en `docs/bitacora-dia3.md`. El recorrido completo sigue pendiente porque auditor y reporte no están implementados.
