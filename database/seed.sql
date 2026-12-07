USE preverix;

INSERT INTO ORGANIZACION
    (organizacion_id, razon_social, nombre_comercial, dominio_oficial)
VALUES
    (1, 'Minera Las Bambas', 'Las Bambas', 'www.lasbambas.com');

INSERT INTO ALIAS_ORGANIZACION
    (alias_id, organizacion_id, alias_texto, idioma)
VALUES
    (1, 1, 'Minera Las Bambas', 'ES'),
    (2, 1, 'Las Bambas', 'EN');

INSERT INTO CARGO
    (cargo_id, codigo, es_simulado, organizacion_id, sede_id, titulo_original,
     idioma_original, titulo_traducido, familia_funcional, nivel)
VALUES
    (1, 'DEMO-CARGO-01', TRUE, 1, NULL, 'Director de Compras', 'ES', NULL,
     'Compras de bienes', 'Gerencia'),
    (2, 'DEMO-CARGO-02', TRUE, 1, NULL, 'Procurement Manager', 'EN', 'Gerente de Compras',
     'Compras de bienes', 'Jefatura / superintendencia'),
    (3, 'DEMO-CARGO-03', TRUE, 1, NULL, 'Comprador de bienes', 'ES', NULL,
     'Compras de bienes', 'Profesional'),
    (4, 'DEMO-CARGO-04', TRUE, 1, NULL, 'Gerente de Contratos', 'ES', NULL,
     'Contratos', 'Gerencia'),
    (5, 'DEMO-CARGO-05', TRUE, 1, NULL, 'Contract Supervisor', 'EN', 'Supervisor de Contratos',
     'Contratos', 'Jefatura / superintendencia'),
    (6, 'DEMO-CARGO-06', TRUE, 1, NULL, 'Especialista en contratos', 'ES', NULL,
     'Contratos', 'Profesional'),
    (7, 'DEMO-CARGO-07', TRUE, 1, NULL, 'Gerente de Materiales', 'ES', NULL,
     'Materiales y almacenes', 'Gerencia'),
    (8, 'DEMO-CARGO-08', TRUE, 1, NULL, 'Supervisor de Almacenes', 'ES', NULL,
     'Materiales y almacenes', 'Jefatura / superintendencia'),
    (9, 'DEMO-CARGO-09', TRUE, 1, NULL, 'Especialista de almacenes', 'ES', NULL,
     'Materiales y almacenes', 'Profesional'),
    (10, 'DEMO-CARGO-10', TRUE, 1, NULL, 'Analista de compras', 'ES', NULL,
     'Compras de bienes', 'Profesional');

INSERT INTO PERSONA
    (persona_id, identificador, nombre_mostrado, es_simulada)
VALUES
    (1, 'DEMO-PERSONA-01', 'Persona ficticia 01', TRUE),
    (2, 'DEMO-PERSONA-02', 'Persona ficticia 02', TRUE),
    (3, 'DEMO-PERSONA-03', 'Persona ficticia 03', TRUE),
    (4, 'DEMO-PERSONA-04', 'Persona ficticia 04', TRUE),
    (5, 'DEMO-PERSONA-05', 'Persona ficticia 05', TRUE),
    (6, 'DEMO-PERSONA-06', 'Persona ficticia 06', TRUE),
    (7, 'DEMO-PERSONA-07', 'Persona ficticia 07', TRUE),
    (8, 'DEMO-PERSONA-08', 'Persona ficticia 08', TRUE);

INSERT INTO VINCULO
    (vinculo_id, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin)
VALUES
    (1, 1, 1, 1, NULL, NULL),
    (2, 2, 1, 2, NULL, NULL),
    (3, 3, 1, 4, NULL, NULL),
    (4, 4, 1, 5, NULL, NULL),
    (5, 5, 1, 6, NULL, NULL),
    (6, 6, 1, 7, NULL, NULL),
    (7, 7, 1, NULL, NULL, NULL),
    (8, 8, 1, NULL, NULL, NULL);

INSERT INTO FUENTE
    (fuente_id, tipo, referencia, autor, seccion, es_simulada,
     fecha_dato, fecha_consulta, origen_canonico)
VALUES
    (1, 'WEB_OFICIAL',
     'https://www.mmg.com/operations/las-bambas/',
     'MMG Limited', 'Overview', FALSE, NULL, '2026-12-06 22:24:00',
     'mmg.com/operations/las-bambas'),
    (2, 'WEB_OFICIAL',
     'https://www.mmg.com/sustainability/social-performance-and-engagement/',
     'MMG Limited', 'Listening and engaging', FALSE, NULL, '2026-12-06 22:24:00',
     'mmg.com/sustainability/social-performance-and-engagement'),
    (3, 'INFORME_ANUAL',
     'https://www.mmg.com/content/uploads/2026/04/MMG_Annual-Report-2025_MDA.pdf',
     'MMG Limited', 'Mines Analysis: Las Bambas; Production, p. 29',
     FALSE, '2025-12-31', '2026-12-06 22:24:00',
     'mmg.com/content/uploads/2026/04/MMG_Annual-Report-2025_MDA.pdf'),
    (4, 'SIMULADA', 'DEMO-SRC-01', 'Dato ficticio', 'Ejemplo de evidencia simulada',
     TRUE, NULL, '2026-12-06 19:24:00', 'DEMO-ORIGEN-01'),
    (5, 'SIMULADA', 'DEMO-SRC-02', 'Dato ficticio', 'Ejemplo de evidencia simulada',
     TRUE, NULL, '2026-12-06 19:24:00', 'DEMO-ORIGEN-02'),
    (6, 'SIMULADA', 'DEMO-SRC-03', 'Dato ficticio', 'Ejemplo de evidencia simulada',
     TRUE, NULL, '2026-12-06 19:24:00', 'DEMO-ORIGEN-03');

INSERT INTO EXPEDIENTE
    (expediente_id, organizacion_id, pais, oferta, ruta, objetivo,
     profundidad, modo, formato_reporte)
VALUES
    (1, 1, 'Peru', 'FRP/PRFV: rejillas, plataformas y tuberias',
     'R00: conocer la organizacion e identificar un cargo o canal pertinente; R01: recibir la primera solicitud de cotizacion por una via oficial.',
     'Identificar con evidencia un cargo o canal pertinente para abrir la cuenta y avanzar hacia la primera solicitud de cotizacion.',
     'ESTANDAR', 'DESDE_CERO', 'PDF');

INSERT INTO CELDA_MATRIZ
    (celda_id, expediente_id, familia, nivel, aplicable, prioridad,
     estado_investigacion, motivo_vacio)
VALUES
    (1, 1, 'Compras de bienes', 'Gerencia', TRUE, 'P2', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (2, 1, 'Compras de bienes', 'Jefatura / superintendencia', TRUE, 'P1', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (3, 1, 'Compras de bienes', 'Profesional', TRUE, 'P1', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (4, 1, 'Contratos', 'Gerencia', TRUE, 'P2', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (5, 1, 'Contratos', 'Jefatura / superintendencia', TRUE, 'P1', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (6, 1, 'Contratos', 'Profesional', TRUE, 'P2', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (7, 1, 'Materiales y almacenes', 'Gerencia', TRUE, 'P3', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (8, 1, 'Materiales y almacenes', 'Jefatura / superintendencia', TRUE, 'P1', 'NO_INVESTIGADA', 'Pendiente de investigacion.'),
    (9, 1, 'Materiales y almacenes', 'Profesional', TRUE, 'P1', 'NO_INVESTIGADA', 'Pendiente de investigacion.');

INSERT INTO ACCION
    (accion_id, expediente_id, cargo_id, responsable_nombre, paso,
     canal, estado, fecha_objetivo, fuente_id, celda_id)
VALUES
    (1, 1, NULL, NULL, 'Registro de proveedor', NULL, 'PENDIENTE', NULL, NULL, 1),
    (2, 1, NULL, NULL, 'Categoria de proveedor', NULL, 'PENDIENTE', NULL, NULL, 2),
    (3, 1, NULL, NULL, 'Identificar interlocutor', NULL, 'PENDIENTE', NULL, NULL, 3),
    (4, 1, NULL, NULL, 'Presentacion', NULL, 'PENDIENTE', NULL, NULL, 4),
    (5, 1, NULL, NULL, 'Evaluacion', NULL, 'PENDIENTE', NULL, NULL, 5),
    (6, 1, NULL, NULL, 'Solicitud de cotizacion (RFQ)', NULL, 'PENDIENTE', NULL, NULL, 6);

INSERT INTO AFIRMACION
    (afirmacion_id, sujeto_tipo, sujeto_id, atributo, valor, fuente_id,
     estado_evidencia, estado_vigencia, version, sustituye_a_id,
     estado_version, creada_en)
VALUES
    (1, 'ORGANIZACION', 1, 'ubicacion',
     'Mina de cobre a cielo abierto cerca de Challhuahuacho, entre las provincias de Cotabambas y Grau, region de Apurimac, Peru.',
     1, 'REPORTADO_POR_TERCERO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 22:24:00'),
    (2, 'ORGANIZACION', 1, 'consorcio_y_operador',
     'Minera Las Bambas pertenece a un consorcio liderado por MMG Limited (62.5%); MMG es el operador.',
     1, 'REPORTADO_POR_TERCERO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 22:24:00'),
    (3, 'ORGANIZACION', 1, 'produccion_cobre_2025',
     'MMG reporto 410834 toneladas de cobre en concentrado para Las Bambas durante 2025.',
     3, 'REPORTADO_POR_TERCERO', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 22:24:00'),
    (4, 'CARGO', 1, 'familia_funcional',
     'Compras', 4, 'DECLARADO_POR_PROFESIONAL', 'HISTORICO', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (5, 'CARGO', 1, 'familia_funcional',
     'Compras de bienes', 5, 'VALIDADO_POR_USUARIO', 'VIGENTE_CON_EVIDENCIA', 2, 4, 'ACTUAL', '2026-12-06 19:24:00'),
    (6, 'CARGO', 1, 'titulo_original',
     'Director de Compras', 4, 'DECLARADO_POR_PROFESIONAL', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (7, 'CARGO', 2, 'titulo_original',
     'Procurement Manager', 4, 'SUGERIDO_POR_PREVERIX', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (8, 'CARGO', 2, 'titulo_traducido',
     'Gerente de Compras', 4, 'SUGERIDO_POR_PREVERIX', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (9, 'CARGO', 3, 'nivel',
     'Profesional', 4, 'CORROBORADO_INDEPENDIENTE', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (10, 'CARGO', 4, 'titulo_original',
     'Gerente de Contratos', 5, 'REPORTADO_POR_TERCERO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (11, 'CARGO', 5, 'titulo_original',
     'Contract Supervisor', 4, 'DECLARADO_POR_PROFESIONAL', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (12, 'CARGO', 5, 'titulo_traducido',
     'Supervisor de Contratos', 5, 'VALIDADO_POR_USUARIO', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (13, 'CARGO', 6, 'familia_funcional',
     'Contratos', 6, 'PENDIENTE_O_EN_CONFLICTO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (14, 'CARGO', 7, 'nivel',
     'Gerencia', 4, 'CORROBORADO_INDEPENDIENTE', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (15, 'CARGO', 8, 'titulo_original',
     'Supervisor de Almacenes', 6, 'SUGERIDO_POR_PREVERIX', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (16, 'CARGO', 9, 'nivel',
     'Profesional', 5, 'DECLARADO_POR_PROFESIONAL', 'HISTORICO', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (17, 'CARGO', 10, 'familia_funcional',
     'Compras de bienes', 6, 'REPORTADO_POR_TERCERO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (18, 'PERSONA', 1, 'nombre_mostrado',
     'Persona ficticia 01', 4, 'CONFIRMADO_POR_CLIENTE', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (19, 'PERSONA', 2, 'nombre_mostrado',
     'Persona ficticia 02', 5, 'SUGERIDO_POR_PREVERIX', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (20, 'PERSONA', 3, 'nombre_mostrado',
     'Persona ficticia 03', 4, 'VALIDADO_POR_USUARIO', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (21, 'PERSONA', 4, 'nombre_mostrado',
     'Persona ficticia 04', 5, 'REPORTADO_POR_TERCERO', 'HISTORICO', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (22, 'PERSONA', 5, 'nombre_mostrado',
     'Persona ficticia 05', 4, 'CORROBORADO_INDEPENDIENTE', 'VIGENTE_CON_EVIDENCIA', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (23, 'PERSONA', 6, 'nombre_mostrado',
     'Persona ficticia 06', 6, 'PENDIENTE_O_EN_CONFLICTO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (24, 'PERSONA', 7, 'nombre_mostrado',
     'Persona ficticia 07', 6, 'SUGERIDO_POR_PREVERIX', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (25, 'PERSONA', 8, 'nombre_mostrado',
     'Persona ficticia 08', 5, 'DECLARADO_POR_PROFESIONAL', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 19:24:00'),
    (26, 'ORGANIZACION', 1, 'plan_participacion_grupos_interes',
     'MMG indica que cada sitio cuenta con un Plan de Participacion de Grupos de Interes que se actualiza anualmente.',
     2, 'REPORTADO_POR_TERCERO', 'VIGENCIA_PENDIENTE', 1, NULL, 'ACTUAL', '2026-12-06 22:24:00');

UPDATE AFIRMACION
SET estado_version = 'REEMPLAZADA'
WHERE afirmacion_id = 4;
