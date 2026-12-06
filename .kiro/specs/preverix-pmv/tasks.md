# Lista de tareas propuesta para el Día 3

Estas tareas se derivan de `requirements.md` y `design.md`. Son un plan; **no se ejecuta ninguna en la entrega del Día 2**.

## Preparación

- [ ] T-01 Crear el proyecto PHP sobre XAMPP y una página de salud local.
- [ ] T-02 Crear base MySQL y migración inicial para las once entidades del modelo.
- [ ] T-03 Añadir claves foráneas, restricciones de fuente obligatoria, enums y unicidad de versiones.

## Expediente y persistencia

- [ ] T-04 Implementar alta/consulta/edición permitida del expediente y persistir sus tres decisiones (R-01, R-02).
- [ ] T-05 Implementar organizaciones, alias ES/EN, sedes, cargos, personas y vínculos separados; validar DEMO- y ausencia de contactos personales (R-06, R-19).
- [ ] T-06 Implementar fuentes con fecha de consulta obligatoria y fecha de dato opcional (R-04).
- [ ] T-07 Implementar afirmaciones con fuente obligatoria, estados controlados, extracto literal validado y versiones de solo anexado (R-05, R-07, R-09, R-10).
- [ ] T-07b Implementar acciones R01: persistir paso, responsable (texto libre), canal, fecha objetivo y estado; permitir que el usuario registre y actualice cada campo; vincular cada acción a las celdas o fuentes que la motivan (R-18).

## Pantallas núcleo

- [ ] T-08 Construir formulario de fuentes y expediente con PHP, HTML, CSS y JavaScript sin frameworks.
- [ ] T-09 Construir matriz familia × nivel y separar no investigado, vacío, conflicto y parcialidad (R-08, R-12, R-14).
- [ ] T-10 Construir directorio con citas, estados de evidencia, vigencia y título original/traducción separados (R-06–R-09).
- [ ] T-11 Añadir revisión humana de afirmaciones antes de persistirlas (R-05, R-10, R-11).

## IA y reporte

- [ ] T-12 Crear esquemas JSON y validación para extractor, auditor y estratega, incluidos enums cerrados (R-10–R-18).
- [ ] T-13 Exponer por MCP solo consultas nombradas de lectura; no incluir operaciones de escritura.
- [ ] T-14 Configurar n8n para orquestar solicitudes y Gemini mediante clave local no versionada.
- [ ] T-15 Exportar PDF que indique fuentes, fecha de dato/consulta, estados, vacíos y acciones (R-03).
- [ ] T-16 Revisar los ocho invariantes con datos de prueba sintéticos, incluida una fuente con texto de inyección.

## Aceptación

- [ ] T-17 Verificar en local que no se guarda afirmación sin fuente ni se sobrescribe versión.
- [ ] T-18 Revisar flujo expediente → matriz → directorio → auditor → plan/reporte y documentar defectos antes de demo.
