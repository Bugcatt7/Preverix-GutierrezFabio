USE preverix;

-- La ACCION local observada era anterior a la revisión del Día 3 y no tenía celda_id.
ALTER TABLE ACCION ADD COLUMN celda_id INT UNSIGNED NULL AFTER fuente_id;

-- Asociar los seis hitos sembrados con su celda original solo cuando coinciden ID y etiqueta.
UPDATE ACCION a
JOIN CELDA_MATRIZ c ON c.celda_id = a.accion_id AND c.expediente_id = a.expediente_id
SET a.celda_id = c.celda_id
WHERE a.accion_id BETWEEN 1 AND 6 AND a.celda_id IS NULL AND a.fuente_id IS NULL
  AND a.paso IN ('Registro de proveedor', 'Categoria de proveedor', 'Identificar interlocutor',
                 'Presentacion', 'Evaluacion', 'Solicitud de cotizacion (RFQ)');

ALTER TABLE ACCION
    ADD COLUMN referencias_agente VARCHAR(1000) NULL AFTER celda_id,
    ADD KEY ix_accion_celda (celda_id),
    DROP FOREIGN KEY fk_accion_fuente,
    ADD CONSTRAINT fk_accion_fuente FOREIGN KEY (fuente_id) REFERENCES FUENTE (fuente_id)
      ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT fk_accion_celda FOREIGN KEY (celda_id) REFERENCES CELDA_MATRIZ (celda_id)
      ON UPDATE RESTRICT ON DELETE RESTRICT,
    ADD CONSTRAINT chk_accion_trazable CHECK (fuente_id IS NOT NULL OR celda_id IS NOT NULL);

CREATE TABLE IF NOT EXISTS REPORTE_AUTOMATIZADO (
    reporte_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    contenido VARCHAR(1000) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reporte_id),
    KEY ix_reporte_expediente_fecha (expediente_id, creado_en),
    CONSTRAINT fk_reporte_expediente FOREIGN KEY (expediente_id) REFERENCES EXPEDIENTE (expediente_id)
      ON UPDATE RESTRICT ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
