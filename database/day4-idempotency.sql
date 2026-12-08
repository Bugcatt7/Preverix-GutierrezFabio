USE preverix;

-- Para bases que ya habian aplicado la migracion D4 anterior a la tabla de huellas.
CREATE TABLE IF NOT EXISTS EXTRACCION_PROCESADA (
    procesamiento_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fuente_id INT UNSIGNED NOT NULL,
    texto_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    procesada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (procesamiento_id),
    UNIQUE KEY uq_extraccion_fuente_texto (fuente_id, texto_sha256),
    CONSTRAINT fk_extraccion_procesada_fuente FOREIGN KEY (fuente_id) REFERENCES FUENTE (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
