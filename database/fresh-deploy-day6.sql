USE preverix;

-- Use only after importing the current database/schema.sql and seed.sql into
-- a new empty database. That schema already contains the Day 4 additions and
-- ACCION.celda_id, but not the Day 5 agent metadata/report table.
ALTER TABLE ACCION
    ADD COLUMN referencias_agente VARCHAR(1000) NULL AFTER celda_id;

CREATE TABLE IF NOT EXISTS REPORTE_AUTOMATIZADO (
    reporte_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    contenido VARCHAR(1000) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reporte_id),
    KEY ix_reporte_expediente_fecha (expediente_id, creado_en),
    CONSTRAINT fk_reporte_expediente FOREIGN KEY (expediente_id)
        REFERENCES EXPEDIENTE (expediente_id)
        ON UPDATE RESTRICT ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
