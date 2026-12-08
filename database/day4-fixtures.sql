USE preverix;

-- Fuentes ficticias del Documento 4. Se pueden ejecutar varias veces sin duplicar referencias.
INSERT INTO FUENTE
    (tipo, referencia, autor, seccion, es_simulada, fecha_dato, fecha_consulta, origen_canonico)
VALUES
    ('OFICIAL_CLIENTE', 'DEMO-F-A', 'Caso ficticio Día 4', 'Texto A', TRUE, '2026-08-12', NOW(), 'DEMO-F-A'),
    ('DECLARACION_PROFESIONAL', 'DEMO-F-B', 'Caso ficticio Día 4', 'Texto B', TRUE, NULL, NOW(), 'DEMO-F-B'),
    ('TERCERO', 'DEMO-F-C', 'Caso ficticio Día 4', 'Texto C', TRUE, '2026-11-03', NOW(), 'DEMO-F-C')
ON DUPLICATE KEY UPDATE
    tipo = VALUES(tipo),
    autor = VALUES(autor),
    seccion = VALUES(seccion),
    es_simulada = VALUES(es_simulada),
    fecha_dato = VALUES(fecha_dato),
    fecha_consulta = VALUES(fecha_consulta),
    origen_canonico = VALUES(origen_canonico);

-- Cargo ficticio sin titular para demostrar buscar_cargos en E5. No es un hallazgo real.
INSERT INTO CARGO
    (codigo, es_simulado, organizacion_id, titulo_original, idioma_original,
     titulo_traducido, familia_funcional, nivel)
SELECT 'DEMO-MCP-CARGO-01', TRUE, o.organizacion_id, 'Analista de contratos',
       'ES', NULL, 'Contratos', 'Profesional'
FROM ORGANIZACION o
WHERE NOT EXISTS (SELECT 1 FROM CARGO WHERE codigo = 'DEMO-MCP-CARGO-01')
ORDER BY o.organizacion_id
LIMIT 1;
