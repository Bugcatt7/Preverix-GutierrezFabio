USE preverix;

-- Ejecutar una sola vez sobre una base Día 3 ya creada.
ALTER TABLE AFIRMACION
    ADD COLUMN texto_literal TEXT NULL AFTER valor,
    ADD COLUMN idioma VARCHAR(10) NULL AFTER texto_literal,
    ADD COLUMN traduccion_es VARCHAR(500) NULL AFTER idioma,
    ADD COLUMN es_inferencia BOOLEAN NOT NULL DEFAULT FALSE AFTER traduccion_es;

DROP TRIGGER IF EXISTS trg_afirmacion_immutable_update;
DELIMITER $$
CREATE TRIGGER trg_afirmacion_immutable_update
BEFORE UPDATE ON AFIRMACION
FOR EACH ROW
BEGIN
    IF NOT (
        OLD.estado_version = 'ACTUAL' AND NEW.estado_version = 'REEMPLAZADA'
        AND NEW.afirmacion_id = OLD.afirmacion_id
        AND NEW.sujeto_tipo = OLD.sujeto_tipo AND NEW.sujeto_id = OLD.sujeto_id
        AND NEW.atributo = OLD.atributo AND NEW.valor <=> OLD.valor
        AND NEW.texto_literal <=> OLD.texto_literal AND NEW.idioma <=> OLD.idioma
        AND NEW.traduccion_es <=> OLD.traduccion_es AND NEW.es_inferencia = OLD.es_inferencia
        AND NEW.fuente_id = OLD.fuente_id
        AND NEW.estado_evidencia = OLD.estado_evidencia AND NEW.estado_vigencia = OLD.estado_vigencia
        AND NEW.version = OLD.version AND NEW.sustituye_a_id <=> OLD.sustituye_a_id
        AND NEW.creada_en = OLD.creada_en
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una afirmacion guardada es inmutable; inserte una nueva version.';
    END IF;
END$$
DELIMITER ;

CREATE TABLE DESCARTE_EXTRACCION (
    descarte_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fuente_id INT UNSIGNED NOT NULL,
    sujeto_tipo VARCHAR(30) NOT NULL,
    sujeto VARCHAR(500) NOT NULL,
    atributo VARCHAR(100) NOT NULL,
    valor TEXT NOT NULL,
    texto_literal TEXT NULL,
    regla VARCHAR(10) NOT NULL,
    motivo VARCHAR(1000) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (descarte_id),
    KEY ix_descarte_fuente (fuente_id),
    CONSTRAINT fk_descarte_fuente FOREIGN KEY (fuente_id) REFERENCES FUENTE (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE EXTRACCION_PROCESADA (
    procesamiento_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fuente_id INT UNSIGNED NOT NULL,
    texto_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    procesada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (procesamiento_id),
    UNIQUE KEY uq_extraccion_fuente_texto (fuente_id, texto_sha256),
    CONSTRAINT fk_extraccion_procesada_fuente FOREIGN KEY (fuente_id) REFERENCES FUENTE (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
