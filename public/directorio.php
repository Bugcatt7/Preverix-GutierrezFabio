<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$pdo = database();
$errors = [];
$filters = [];
$filterDefinitions = [
    'estado_evidencia' => EVIDENCE_STATUSES,
    'estado_vigencia' => VALIDITY_STATUSES,
];

foreach ($filterDefinitions as $key => $allowed) {
    $value = $_GET[$key] ?? '';
    if (!is_string($value) || ($value !== '' && !in_array($value, $allowed, true))) {
        $errors[] = 'El filtro ' . $key . ' no tiene un valor permitido.';
        continue;
    }
    if ($value !== '') {
        $filters[$key] = $value;
    }
}

foreach (['familia_funcional', 'nivel'] as $key) {
    $value = $_GET[$key] ?? '';
    if (!is_string($value) || text_length($value) > 100) {
        $errors[] = 'El filtro ' . $key . ' no tiene un valor válido.';
    } elseif ($value !== '') {
        $filters[$key] = $value;
    }
}

$simulatedFilter = $_GET['simulado'] ?? '';
if (!is_string($simulatedFilter) || !in_array($simulatedFilter, ['', 'si', 'no'], true)) {
    $errors[] = 'El filtro de datos simulados no tiene un valor permitido.';
    $simulatedFilter = '';
}

$families = $pdo->query('SELECT DISTINCT familia_funcional FROM CARGO ORDER BY familia_funcional')->fetchAll(PDO::FETCH_COLUMN);
$levels = $pdo->query('SELECT DISTINCT nivel FROM CARGO ORDER BY nivel')->fetchAll(PDO::FETCH_COLUMN);
$organizationAliases = $pdo->query(
    'SELECT o.razon_social, o.nombre_comercial,
            GROUP_CONCAT(CONCAT(a.alias_texto, \' (\', a.idioma, \')\') ORDER BY a.idioma SEPARATOR \', \') AS alias_textos
     FROM ORGANIZACION o
     LEFT JOIN ALIAS_ORGANIZACION a ON a.organizacion_id = o.organizacion_id
     GROUP BY o.organizacion_id, o.razon_social, o.nombre_comercial
     ORDER BY o.razon_social'
)->fetchAll();

$conditions = ['1 = 1'];
$parameters = [];
if (isset($filters['familia_funcional'])) {
    $conditions[] = '(
        (s.sujeto_tipo = \'CARGO\' AND s.familia_funcional = :familia_cargo)
        OR (s.sujeto_tipo = \'PERSONA\' AND EXISTS (
            SELECT 1
            FROM VINCULO vf
            JOIN CARGO cf ON cf.cargo_id = vf.cargo_id
            WHERE vf.persona_id = s.sujeto_id AND cf.familia_funcional = :familia_persona
        ))
    )';
    $parameters['familia_cargo'] = $filters['familia_funcional'];
    $parameters['familia_persona'] = $filters['familia_funcional'];
}
if (isset($filters['nivel'])) {
    $conditions[] = '(
        (s.sujeto_tipo = \'CARGO\' AND s.nivel = :nivel_cargo)
        OR (s.sujeto_tipo = \'PERSONA\' AND EXISTS (
            SELECT 1
            FROM VINCULO vn
            JOIN CARGO cn ON cn.cargo_id = vn.cargo_id
            WHERE vn.persona_id = s.sujeto_id AND cn.nivel = :nivel_persona
        ))
    )';
    $parameters['nivel_cargo'] = $filters['nivel'];
    $parameters['nivel_persona'] = $filters['nivel'];
}
if (isset($filters['estado_evidencia']) || isset($filters['estado_vigencia'])) {
    $claimConditions = [
        'a.sujeto_tipo = s.sujeto_tipo',
        'a.sujeto_id = s.sujeto_id',
        'a.estado_version = \'ACTUAL\'',
    ];
    if (isset($filters['estado_evidencia'])) {
        $claimConditions[] = 'a.estado_evidencia = :estado_evidencia';
        $parameters['estado_evidencia'] = $filters['estado_evidencia'];
    }
    if (isset($filters['estado_vigencia'])) {
        $claimConditions[] = 'a.estado_vigencia = :estado_vigencia';
        $parameters['estado_vigencia'] = $filters['estado_vigencia'];
    }
    $conditions[] = 'EXISTS (SELECT 1 FROM AFIRMACION a WHERE ' . implode(' AND ', $claimConditions) . ')';
}
if ($simulatedFilter !== '') {
    $conditions[] = 's.es_simulado = :es_simulado';
    $parameters['es_simulado'] = $simulatedFilter === 'si' ? 1 : 0;
}

$subjectsStatement = $pdo->prepare(
    'SELECT s.sujeto_tipo, s.sujeto_id, s.sujeto_nombre, s.titulo_original,
            s.titulo_traducido, s.familia_funcional, s.nivel,
            s.familias_vinculadas, s.niveles_vinculados, s.es_simulado,
            s.tiene_titular, s.tiene_cargo,
            (SELECT COUNT(*)
             FROM AFIRMACION ac
             WHERE ac.sujeto_tipo = s.sujeto_tipo
               AND ac.sujeto_id = s.sujeto_id
               AND ac.estado_version = \'ACTUAL\') AS cantidad_afirmaciones
     FROM (
        SELECT \'CARGO\' AS sujeto_tipo, c.cargo_id AS sujeto_id,
               c.titulo_original AS sujeto_nombre, c.titulo_original,
               c.titulo_traducido, c.familia_funcional, c.nivel, c.es_simulado,
               c.familia_funcional AS familias_vinculadas, c.nivel AS niveles_vinculados,
               EXISTS (SELECT 1 FROM VINCULO vh WHERE vh.cargo_id = c.cargo_id) AS tiene_titular,
               0 AS tiene_cargo
        FROM CARGO c
        UNION ALL
        SELECT \'PERSONA\' AS sujeto_tipo, p.persona_id AS sujeto_id,
               p.nombre_mostrado AS sujeto_nombre, NULL AS titulo_original,
               NULL AS titulo_traducido, NULL AS familia_funcional, NULL AS nivel, p.es_simulada AS es_simulado,
               (SELECT GROUP_CONCAT(DISTINCT cp.familia_funcional ORDER BY cp.familia_funcional SEPARATOR \', \')
                FROM VINCULO vpf JOIN CARGO cp ON cp.cargo_id = vpf.cargo_id
                WHERE vpf.persona_id = p.persona_id) AS familias_vinculadas,
               (SELECT GROUP_CONCAT(DISTINCT cp.nivel ORDER BY cp.nivel SEPARATOR \', \')
                FROM VINCULO vpn JOIN CARGO cp ON cp.cargo_id = vpn.cargo_id
                WHERE vpn.persona_id = p.persona_id) AS niveles_vinculados,
               0 AS tiene_titular,
               EXISTS (
                   SELECT 1 FROM VINCULO vp
                   WHERE vp.persona_id = p.persona_id AND vp.cargo_id IS NOT NULL
               ) AS tiene_cargo
        FROM PERSONA p
     ) s
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY s.sujeto_tipo, s.sujeto_nombre'
);
$subjectsStatement->execute($parameters);
$subjects = $subjectsStatement->fetchAll();

$claimRows = $pdo->query(
    'SELECT a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.texto_literal, a.idioma, a.traduccion_es, a.estado_evidencia,
            a.estado_vigencia, a.version, f.referencia, f.fecha_dato,
            f.fecha_consulta, f.es_simulada AS fuente_simulada
     FROM AFIRMACION a
     JOIN FUENTE f ON f.fuente_id = a.fuente_id
     WHERE a.estado_version = \'ACTUAL\'
     ORDER BY a.atributo, a.version DESC'
)->fetchAll();

$claimsBySubject = [];
foreach ($claimRows as $claim) {
    $key = $claim['sujeto_tipo'] . ':' . $claim['sujeto_id'];
    $claimsBySubject[$key][] = $claim;
}

render_header('Directorio');
render_errors($errors);
?>
<section class="panel">
    <p>El directorio incluye todos los cargos y personas registrados. «Sin titular» y «sin cargo asociado» describen lo que está registrado; no prueban inexistencia ni vacancia.</p>
    <?php foreach ($organizationAliases as $organization): ?>
        <p><strong>Organización:</strong> <?= escape_html($organization['razon_social']) ?><?= $organization['nombre_comercial'] !== $organization['razon_social'] ? ' · ' . escape_html($organization['nombre_comercial']) : '' ?>
            <?php if ($organization['alias_textos']): ?><br><strong>Alias (no sustituyen el nombre oficial):</strong> <?= escape_html($organization['alias_textos']) ?><?php endif; ?></p>
    <?php endforeach; ?>
    <form method="get" action="directorio.php" class="form-grid filters">
        <label>Familia funcional
            <select name="familia_funcional">
                <option value="">Todas</option>
                <?php foreach ($families as $family): ?>
                    <option value="<?= escape_html($family) ?>" <?= ($filters['familia_funcional'] ?? '') === $family ? 'selected' : '' ?>><?= escape_html($family) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Nivel
            <select name="nivel">
                <option value="">Todos</option>
                <?php foreach ($levels as $level): ?>
                    <option value="<?= escape_html($level) ?>" <?= ($filters['nivel'] ?? '') === $level ? 'selected' : '' ?>><?= escape_html($level) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Estado de evidencia
            <select name="estado_evidencia"><option value="">Todos</option>
                <?php foreach (EVIDENCE_STATUSES as $status): ?>
                    <option value="<?= escape_html($status) ?>" <?= ($filters['estado_evidencia'] ?? '') === $status ? 'selected' : '' ?>><?= escape_html(evidence_label($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Vigencia
            <select name="estado_vigencia"><option value="">Todas</option>
                <?php foreach (VALIDITY_STATUSES as $status): ?>
                    <option value="<?= escape_html($status) ?>" <?= ($filters['estado_vigencia'] ?? '') === $status ? 'selected' : '' ?>><?= escape_html(validity_label($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Datos simulados
            <select name="simulado">
                <option value="">Todos</option>
                <option value="si" <?= $simulatedFilter === 'si' ? 'selected' : '' ?>>Solo simulados</option>
                <option value="no" <?= $simulatedFilter === 'no' ? 'selected' : '' ?>>Sin marca de simulado</option>
            </select>
        </label>
        <div class="actions"><button type="submit">Aplicar filtros</button><a class="button secondary" href="directorio.php">Limpiar</a></div>
    </form>
</section>

<section class="panel">
    <h2>Cargos y personas (<?= count($subjects) ?>)</h2>
    <?php if ($subjects === []): ?>
        <p>No hay registros para estos filtros. Un resultado vacío no demuestra que un cargo o una persona no exista.</p>
    <?php else: ?>
        <div class="directory-list">
            <?php foreach ($subjects as $subject): ?>
                <?php
                    $subjectKey = $subject['sujeto_tipo'] . ':' . $subject['sujeto_id'];
                    $subjectClaims = $claimsBySubject[$subjectKey] ?? [];
                    $isSimulated = (bool) $subject['es_simulado'];
                    $detailUrl = 'detalle.php?tipo=' . rawurlencode($subject['sujeto_tipo']) . '&sujeto_id=' . rawurlencode((string) $subject['sujeto_id']);
                ?>
                <article class="directory-card">
                    <header class="directory-card-header">
                        <div class="directory-identity">
                        <a href="<?= escape_html($detailUrl) ?>"><?= escape_html($subject['sujeto_nombre']) ?></a>
                        <div class="directory-subtitle"><?= escape_html($subject['sujeto_tipo']) ?> · ID <?= escape_html($subject['sujeto_id']) ?>
                            <?php if ($isSimulated): ?><span class="badge demo">Simulado</span><?php endif; ?>
                        </div>
                        <?php if ($subject['sujeto_tipo'] === 'CARGO' && $subject['titulo_traducido']): ?>
                            <div class="directory-translation">Original: <?= escape_html($subject['titulo_original']) ?> <span aria-hidden="true">·</span> Traducción: <?= escape_html($subject['titulo_traducido']) ?></div>
                        <?php endif; ?>
                        </div>
                        <a class="button secondary directory-action" href="<?= escape_html($detailUrl) ?>">Ver detalle e historial</a>
                    </header>
                    <div class="directory-meta">
                        <div class="directory-meta-item"><span class="directory-label">Familia / nivel</span>
                        <?php if ($subject['sujeto_tipo'] === 'CARGO'): ?>
                            <?= escape_html($subject['familia_funcional']) ?> · <?= escape_html($subject['nivel']) ?>
                        <?php elseif ($subject['familias_vinculadas']): ?>
                            <?= escape_html($subject['familias_vinculadas']) ?> · <?= escape_html($subject['niveles_vinculados']) ?>
                        <?php else: ?>Sin familia/nivel asociado<?php endif; ?>
                        </div>
                        <div class="directory-meta-item"><span class="directory-label">Relación registrada</span>
                        <?php if ($subject['sujeto_tipo'] === 'CARGO'): ?>
                            <?= $subject['tiene_titular'] ? 'Con persona vinculada' : 'Sin titular registrado; no se infiere vacancia.' ?>
                        <?php else: ?>
                            <?= $subject['tiene_cargo'] ? 'Con cargo asociado' : 'Sin cargo asociado; no se infiere inexistencia de cargo.' ?>
                        <?php endif; ?>
                        </div>
                    </div>
                    <section class="directory-evidence" aria-label="Evidencia actual">
                        <h3>Evidencia actual</h3>
                        <?php if ($subjectClaims === []): ?>
                            <p class="directory-empty-evidence">Sin evidencia encontrada</p>
                        <?php else: ?>
                            <div class="directory-claims">
                            <?php foreach ($subjectClaims as $claim): ?>
                                <?php
                                    $isSuggested = $claim['estado_evidencia'] === 'SUGERIDO_POR_PREVERIX';
                                    $sourceUrl = filter_var($claim['referencia'], FILTER_VALIDATE_URL);
                                    $sourceScheme = $sourceUrl === false ? '' : strtolower((string) parse_url($claim['referencia'], PHP_URL_SCHEME));
                                ?>
                                <div class="claim-summary">
                                    <strong><?= escape_html($claim['atributo']) ?>:</strong> <?= nl2br(escape_html($claim['valor'])) ?>
                                    <?php if ($claim['traduccion_es']): ?><div class="muted">Traducción: <?= escape_html($claim['traduccion_es']) ?></div><?php endif; ?>
                                    <?php if ($claim['texto_literal']): ?><div class="muted">Literal: <?= escape_html($claim['texto_literal']) ?></div><?php endif; ?>
                                    <div><span class="badge <?= $isSuggested ? 'suggested' : '' ?>"><?= escape_html(evidence_label($claim['estado_evidencia'])) ?></span>
                                        <span class="badge"><?= escape_html(validity_label($claim['estado_vigencia'])) ?></span></div>
                                    <?php if ($isSuggested): ?><strong>No es un hecho confirmado.</strong><?php endif; ?>
                                    <?php if ($claim['fuente_simulada']): ?>
                                        <span class="badge demo">Fuente simulada</span>
                                        <div><span class="badge demo">Estado ilustrativo: no confirma al cliente real</span></div>
                                    <?php endif; ?>
                                    <div class="muted">Dato: <?= escape_html($claim['fecha_dato'] ?: 'sin fecha') ?> · Consulta: <?= escape_html($claim['fecha_consulta']) ?></div>
                                    <div class="muted">Fuente:
                                        <?php if ($sourceScheme === 'http' || $sourceScheme === 'https'): ?>
                                            <a href="<?= escape_html($claim['referencia']) ?>" target="_blank" rel="noopener noreferrer"><?= escape_html($claim['referencia']) ?></a>
                                        <?php else: ?><?= escape_html($claim['referencia']) ?><?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
