CREATE DATABASE IF NOT EXISTS preverix
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE preverix;

CREATE TABLE IF NOT EXISTS ORGANIZACION (
    organizacion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NOT NULL,
    dominio_oficial VARCHAR(255) NOT NULL,
    PRIMARY KEY (organizacion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ALIAS_ORGANIZACION (
    alias_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    alias_texto VARCHAR(255) NOT NULL,
    idioma ENUM('ES', 'EN') NOT NULL,
    PRIMARY KEY (alias_id),
    UNIQUE KEY uq_alias_organizacion_idioma_texto (organizacion_id, idioma, alias_texto),
    CONSTRAINT chk_alias_idioma CHECK (idioma <> ''),
    CONSTRAINT fk_alias_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES ORGANIZACION (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS SEDE (
    sede_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    ubicacion_publicada VARCHAR(500) NULL,
    PRIMARY KEY (sede_id),
    CONSTRAINT fk_sede_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES ORGANIZACION (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS CARGO (
    cargo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(64) NOT NULL,
    es_simulado BOOLEAN NOT NULL DEFAULT FALSE,
    organizacion_id INT UNSIGNED NOT NULL,
    sede_id INT UNSIGNED NULL,
    titulo_original VARCHAR(255) NOT NULL,
    idioma_original VARCHAR(10) NOT NULL,
    titulo_traducido VARCHAR(255) NULL,
    familia_funcional VARCHAR(100) NOT NULL,
    nivel VARCHAR(100) NOT NULL,
    PRIMARY KEY (cargo_id),
    UNIQUE KEY uq_cargo_codigo (codigo),
    KEY ix_cargo_familia_nivel (familia_funcional, nivel),
    CONSTRAINT chk_cargo_simulado_codigo
        CHECK (es_simulado = FALSE OR LEFT(BINARY codigo, 5) = BINARY 'DEMO-'),
    CONSTRAINT fk_cargo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES ORGANIZACION (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_cargo_sede
        FOREIGN KEY (sede_id) REFERENCES SEDE (sede_id)
        ON UPDATE RESTRICT ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS PERSONA (
    persona_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador VARCHAR(64) NOT NULL,
    nombre_mostrado VARCHAR(255) NOT NULL,
    es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (persona_id),
    UNIQUE KEY uq_persona_identificador (identificador),
    CONSTRAINT chk_persona_simulada_identificador
        CHECK (es_simulada = FALSE OR LEFT(BINARY identificador, 5) = BINARY 'DEMO-')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS VINCULO (
    vinculo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id INT UNSIGNED NOT NULL,
    organizacion_id INT UNSIGNED NOT NULL,
    cargo_id INT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    PRIMARY KEY (vinculo_id),
    KEY ix_vinculo_persona (persona_id),
    KEY ix_vinculo_organizacion (organizacion_id),
    KEY ix_vinculo_cargo (cargo_id),
    CONSTRAINT fk_vinculo_persona
        FOREIGN KEY (persona_id) REFERENCES PERSONA (persona_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES ORGANIZACION (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_cargo
        FOREIGN KEY (cargo_id) REFERENCES CARGO (cargo_id)
        ON UPDATE RESTRICT ON DELETE SET NULL,
    CONSTRAINT chk_vinculo_fechas
        CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS FUENTE (
    fuente_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo VARCHAR(50) NOT NULL,
    referencia VARCHAR(2048) NOT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(255) NULL,
    es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
    fecha_dato DATE NULL,
    fecha_consulta DATETIME NOT NULL,
    origen_canonico VARCHAR(255) NULL,
    PRIMARY KEY (fuente_id),
    UNIQUE KEY uq_fuente_referencia (referencia(255)),
    CONSTRAINT chk_fuente_simulada_referencia
        CHECK (es_simulada = FALSE OR LEFT(BINARY referencia, 5) = BINARY 'DEMO-')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS AFIRMACION (
    afirmacion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sujeto_tipo ENUM('ORGANIZACION', 'CARGO', 'PERSONA') NOT NULL,
    sujeto_id INT UNSIGNED NOT NULL,
    atributo VARCHAR(100) NOT NULL,
    valor TEXT NOT NULL,
    texto_literal TEXT NULL,
    idioma VARCHAR(10) NULL,
    traduccion_es VARCHAR(500) NULL,
    es_inferencia BOOLEAN NOT NULL DEFAULT FALSE,
    fuente_id INT UNSIGNED NOT NULL,
    estado_evidencia ENUM(
        'CONFIRMADO_POR_CLIENTE',
        'DECLARADO_POR_PROFESIONAL',
        'CORROBORADO_INDEPENDIENTE',
        'REPORTADO_POR_TERCERO',
        'SUGERIDO_POR_PREVERIX',
        'PENDIENTE_O_EN_CONFLICTO',
        'VALIDADO_POR_USUARIO'
    ) NOT NULL,
    estado_vigencia ENUM(
        'VIGENTE_CON_EVIDENCIA',
        'VIGENCIA_PENDIENTE',
        'HISTORICO'
    ) NOT NULL,
    version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    sustituye_a_id INT UNSIGNED NULL,
    estado_version ENUM('ACTUAL', 'REEMPLAZADA') NOT NULL DEFAULT 'ACTUAL',
    creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (afirmacion_id),
    UNIQUE KEY uq_afirmacion_version_logica (sujeto_tipo, sujeto_id, atributo, version),
    KEY ix_afirmacion_fuente (fuente_id),
    KEY ix_afirmacion_sustituye (sustituye_a_id),
    CONSTRAINT chk_afirmacion_sujeto_tipo CHECK (sujeto_tipo <> ''),
    CONSTRAINT chk_afirmacion_estado_evidencia CHECK (estado_evidencia <> ''),
    CONSTRAINT chk_afirmacion_estado_vigencia CHECK (estado_vigencia <> ''),
    CONSTRAINT chk_afirmacion_estado_version CHECK (estado_version <> ''),
    CONSTRAINT chk_afirmacion_version_sustitucion
        CHECK (
            (version = 1 AND sustituye_a_id IS NULL)
            OR (version > 1 AND sustituye_a_id IS NOT NULL)
        ),
    CONSTRAINT fk_afirmacion_fuente
        FOREIGN KEY (fuente_id) REFERENCES FUENTE (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_sustituye
        FOREIGN KEY (sustituye_a_id) REFERENCES AFIRMACION (afirmacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS DESCARTE_EXTRACCION (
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

CREATE TABLE IF NOT EXISTS EXPEDIENTE (
    expediente_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    pais VARCHAR(100) NOT NULL,
    oferta VARCHAR(500) NOT NULL,
    ruta TEXT NOT NULL,
    objetivo TEXT NOT NULL,
    profundidad VARCHAR(50) NOT NULL,
    modo VARCHAR(50) NOT NULL,
    formato_reporte VARCHAR(50) NOT NULL,
    PRIMARY KEY (expediente_id),
    CONSTRAINT fk_expediente_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES ORGANIZACION (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS CELDA_MATRIZ (
    celda_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    familia VARCHAR(100) NOT NULL,
    nivel VARCHAR(100) NOT NULL,
    aplicable BOOLEAN NOT NULL DEFAULT TRUE,
    prioridad ENUM('P1', 'P2', 'P3') NOT NULL,
    estado_investigacion ENUM(
        'NO_INVESTIGADA',
        'SIN_EVIDENCIA',
        'PARCIAL',
        'CONFLICTO',
        'EVIDENCIA_ENCONTRADA'
    ) NOT NULL,
    motivo_vacio VARCHAR(500) NULL,
    PRIMARY KEY (celda_id),
    UNIQUE KEY uq_celda_expediente_familia_nivel (expediente_id, familia, nivel),
    CONSTRAINT chk_celda_prioridad CHECK (prioridad <> ''),
    CONSTRAINT chk_celda_estado_investigacion CHECK (estado_investigacion <> ''),
    CONSTRAINT fk_celda_expediente
        FOREIGN KEY (expediente_id) REFERENCES EXPEDIENTE (expediente_id)
        ON UPDATE RESTRICT ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ACCION (
    accion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    cargo_id INT UNSIGNED NULL,
    responsable_nombre VARCHAR(255) NULL,
    paso VARCHAR(255) NOT NULL,
    canal VARCHAR(255) NULL,
    estado ENUM('PENDIENTE', 'EN_CURSO', 'COMPLETADA', 'BLOQUEADA') NOT NULL DEFAULT 'PENDIENTE',
    fecha_objetivo DATE NULL,
    fuente_id INT UNSIGNED NULL,
    celda_id INT UNSIGNED NULL,
    PRIMARY KEY (accion_id),
    KEY ix_accion_cargo (cargo_id),
    KEY ix_accion_fuente (fuente_id),
    KEY ix_accion_celda (celda_id),
    CONSTRAINT chk_accion_estado CHECK (estado <> ''),
    CONSTRAINT chk_accion_trazable CHECK (fuente_id IS NOT NULL OR celda_id IS NOT NULL),
    CONSTRAINT fk_accion_expediente
        FOREIGN KEY (expediente_id) REFERENCES EXPEDIENTE (expediente_id)
        ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT fk_accion_cargo
        FOREIGN KEY (cargo_id) REFERENCES CARGO (cargo_id)
        ON UPDATE RESTRICT ON DELETE SET NULL,
    CONSTRAINT fk_accion_fuente
        FOREIGN KEY (fuente_id) REFERENCES FUENTE (fuente_id)
        ON UPDATE RESTRICT ON DELETE SET NULL,
    CONSTRAINT fk_accion_celda
        FOREIGN KEY (celda_id) REFERENCES CELDA_MATRIZ (celda_id)
        ON UPDATE RESTRICT ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TRIGGER IF EXISTS trg_afirmacion_immutable_update;
DROP TRIGGER IF EXISTS trg_afirmacion_immutable_delete;

DELIMITER $$

CREATE TRIGGER trg_afirmacion_immutable_update
BEFORE UPDATE ON AFIRMACION
FOR EACH ROW
BEGIN
    IF NOT (
        OLD.estado_version = 'ACTUAL'
        AND NEW.estado_version = 'REEMPLAZADA'
        AND NEW.afirmacion_id = OLD.afirmacion_id
        AND NEW.sujeto_tipo = OLD.sujeto_tipo
        AND NEW.sujeto_id = OLD.sujeto_id
        AND NEW.atributo = OLD.atributo
        AND NEW.valor <=> OLD.valor
        AND NEW.texto_literal <=> OLD.texto_literal
        AND NEW.idioma <=> OLD.idioma
        AND NEW.traduccion_es <=> OLD.traduccion_es
        AND NEW.es_inferencia = OLD.es_inferencia
        AND NEW.fuente_id = OLD.fuente_id
        AND NEW.estado_evidencia = OLD.estado_evidencia
        AND NEW.estado_vigencia = OLD.estado_vigencia
        AND NEW.version = OLD.version
        AND NEW.sustituye_a_id <=> OLD.sustituye_a_id
        AND NEW.creada_en = OLD.creada_en
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una afirmacion guardada es inmutable; inserte una nueva version.';
    END IF;
END$$

CREATE TRIGGER trg_afirmacion_immutable_delete
BEFORE DELETE ON AFIRMACION
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Las afirmaciones historicas no se pueden eliminar.';
END$$

DELIMITER ;
