<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$pdo = database();
$type = $_GET['tipo'] ?? '';
$subjectIdValue = $_GET['sujeto_id'] ?? '';
$allowedTypes = ['ORGANIZACION', 'CARGO', 'PERSONA'];
$subjectId = is_string($subjectIdValue) ? filter_var($subjectIdValue, FILTER_VALIDATE_INT) : false;

if (!is_string($type) || !in_array($type, $allowedTypes, true) || $subjectId === false || $subjectId < 1) {
    http_response_code(400);
    render_header('Detalle de evidencia');
    echo '<div class="notice error" role="alert">El sujeto solicitado no es válido.</div>';
    render_footer();
    exit;
}

$subjectId = (int) $subjectId;
$subject = null;
$relationships = [];
$aliases = [];
if ($type === 'ORGANIZACION') {
    $statement = $pdo->prepare('SELECT * FROM ORGANIZACION WHERE organizacion_id = :id');
    $statement->execute(['id' => $subjectId]);
    $subject = $statement->fetch();
    if ($subject !== false) {
        $aliasStatement = $pdo->prepare('SELECT alias_texto, idioma FROM ALIAS_ORGANIZACION WHERE organizacion_id = :id ORDER BY idioma, alias_texto');
        $aliasStatement->execute(['id' => $subjectId]);
        $aliases = $aliasStatement->fetchAll();
    }
} elseif ($type === 'CARGO') {
    $statement = $pdo->prepare(
        'SELECT c.*, o.razon_social, s.nombre AS sede_nombre
         FROM CARGO c
         JOIN ORGANIZACION o ON o.organizacion_id = c.organizacion_id
         LEFT JOIN SEDE s ON s.sede_id = c.sede_id
         WHERE c.cargo_id = :id'
    );
    $statement->execute(['id' => $subjectId]);
    $subject = $statement->fetch();
    if ($subject !== false) {
        $relationshipStatement = $pdo->prepare(
            'SELECT p.persona_id, p.identificador, p.nombre_mostrado, p.es_simulada,
                    v.fecha_inicio, v.fecha_fin
             FROM VINCULO v
             JOIN PERSONA p ON p.persona_id = v.persona_id
             WHERE v.cargo_id = :id
             ORDER BY v.fecha_inicio DESC, p.persona_id'
        );
        $relationshipStatement->execute(['id' => $subjectId]);
        $relationships = $relationshipStatement->fetchAll();
    }
} else {
    $statement = $pdo->prepare('SELECT * FROM PERSONA WHERE persona_id = :id');
    $statement->execute(['id' => $subjectId]);
    $subject = $statement->fetch();
    if ($subject !== false) {
        $relationshipStatement = $pdo->prepare(
            'SELECT v.fecha_inicio, v.fecha_fin, c.cargo_id, c.titulo_original,
                    c.titulo_traducido, c.codigo, o.razon_social
             FROM VINCULO v
             JOIN ORGANIZACION o ON o.organizacion_id = v.organizacion_id
             LEFT JOIN CARGO c ON c.cargo_id = v.cargo_id
             WHERE v.persona_id = :id
             ORDER BY v.fecha_inicio DESC, v.vinculo_id'
        );
        $relationshipStatement->execute(['id' => $subjectId]);
        $relationships = $relationshipStatement->fetchAll();
    }
}

if ($subject === false || $subject === null) {
    http_response_code(404);
    render_header('Detalle de evidencia');
    echo '<div class="notice error" role="alert">No se encontró el sujeto solicitado.</div>';
    render_footer();
    exit;
}

$claimsStatement = $pdo->prepare(
    'SELECT a.*, f.referencia, f.fecha_dato, f.fecha_consulta, f.es_simulada AS fuente_simulada
     FROM AFIRMACION a
     JOIN FUENTE f ON f.fuente_id = a.fuente_id
     WHERE a.sujeto_tipo = :tipo AND a.sujeto_id = :id
     ORDER BY a.atributo, a.version DESC'
);
$claimsStatement->execute(['tipo' => $type, 'id' => $subjectId]);
$claims = $claimsStatement->fetchAll();

render_header('Detalle de evidencia');
?>
<section class="panel">
    <p><a href="directorio.php">← Volver al directorio</a></p>
    <?php if ($type === 'ORGANIZACION'): ?>
        <h2><?= escape_html($subject['razon_social']) ?></h2>
        <dl class="details">
            <dt>Nombre comercial</dt><dd><?= escape_html($subject['nombre_comercial']) ?></dd>
            <dt>Dominio oficial registrado</dt><dd><?= escape_html($subject['dominio_oficial']) ?></dd>
            <dt>Alias</dt><dd><?php if ($aliases === []): ?>Sin alias registrados<?php else: ?>
                <?php foreach ($aliases as $alias): ?><span class="badge"><?= escape_html($alias['idioma']) ?>: <?= escape_html($alias['alias_texto']) ?></span> <?php endforeach; ?>
            <?php endif; ?></dd>
        </dl>
    <?php elseif ($type === 'CARGO'): ?>
        <h2><?= escape_html($subject['titulo_original']) ?><?= $subject['es_simulado'] ? ' · SIMULADO' : '' ?></h2>
        <dl class="details">
            <dt>Código</dt><dd><?= escape_html($subject['codigo']) ?></dd>
            <dt>Título original (sin traducir)</dt><dd><?= escape_html($subject['titulo_original']) ?></dd>
            <dt>Idioma original</dt><dd><?= escape_html($subject['idioma_original']) ?></dd>
            <dt>Traducción registrada</dt><dd><?= escape_html($subject['titulo_traducido'] ?: 'No registrada') ?></dd>
            <dt>Familia / nivel</dt><dd><?= escape_html($subject['familia_funcional']) ?> · <?= escape_html($subject['nivel']) ?></dd>
            <dt>Organización / sede</dt><dd><?= escape_html($subject['razon_social']) ?> · <?= escape_html($subject['sede_nombre'] ?: 'Sin sede asociada') ?></dd>
        </dl>
        <h3>Vínculos de personas</h3>
        <?php if ($relationships === []): ?><p>Sin personas vinculadas; esto no implica que el cargo esté vacante.</p><?php else: ?>
            <ul><?php foreach ($relationships as $relationship): ?>
                <li><a href="detalle.php?tipo=PERSONA&amp;sujeto_id=<?= escape_html($relationship['persona_id']) ?>"><?= escape_html($relationship['nombre_mostrado']) ?></a>
                    · <?= escape_html($relationship['fecha_inicio'] ?: 'inicio sin fecha') ?>–<?= escape_html($relationship['fecha_fin'] ?: 'vigente o sin fecha fin') ?>
                    <?= $relationship['es_simulada'] ? '<span class="badge demo">Simulado</span>' : '' ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    <?php else: ?>
        <h2><?= escape_html($subject['nombre_mostrado']) ?><?= $subject['es_simulada'] ? ' · SIMULADO' : '' ?></h2>
        <dl class="details"><dt>Identificador</dt><dd><?= escape_html($subject['identificador']) ?></dd></dl>
        <h3>Historial de vínculos</h3>
        <?php if ($relationships === []): ?><p>Sin vínculos registrados; no se infiere que la persona no tenga un cargo.</p><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Organización</th><th>Cargo</th><th>Inicio</th><th>Fin</th></tr></thead><tbody>
                <?php foreach ($relationships as $relationship): ?><tr>
                    <td><?= escape_html($relationship['razon_social']) ?></td>
                    <td><?php if ($relationship['cargo_id']): ?><a href="detalle.php?tipo=CARGO&amp;sujeto_id=<?= escape_html($relationship['cargo_id']) ?>"><?= escape_html($relationship['titulo_original']) ?></a><?php else: ?>Sin cargo asociado<?php endif; ?>
                        <?= $relationship['titulo_traducido'] ? '<span class="muted"> · Traducción: ' . escape_html($relationship['titulo_traducido']) . '</span>' : '' ?></td>
                    <td><?= escape_html($relationship['fecha_inicio'] ?: 'Sin fecha') ?></td>
                    <td><?= escape_html($relationship['fecha_fin'] ?: 'Sin fecha fin') ?></td>
                </tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Afirmaciones e historial de versiones</h2>
    <?php if ($claims === []): ?>
        <p>Sin evidencia registrada para este sujeto. No investigado no significa inexistente.</p>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Atributo / versión</th><th>Valor</th><th>Estado de versión</th><th>Evidencia y vigencia</th><th>Fuente y fechas</th><th></th></tr></thead><tbody>
            <?php foreach ($claims as $claim): ?>
                <?php
                    $suggested = $claim['estado_evidencia'] === 'SUGERIDO_POR_PREVERIX';
                    $sourceUrl = filter_var($claim['referencia'], FILTER_VALIDATE_URL);
                    $sourceScheme = $sourceUrl === false ? '' : strtolower((string) parse_url($claim['referencia'], PHP_URL_SCHEME));
                ?>
                <tr class="<?= $claim['estado_version'] === 'REEMPLAZADA' ? 'replaced' : '' ?>">
                    <td><?= escape_html($claim['atributo']) ?><div class="muted">Versión <?= escape_html($claim['version']) ?> · <?= escape_html($claim['creada_en']) ?></div></td>
                    <td><?= nl2br(escape_html($claim['valor'])) ?>
                        <?php if (!empty($claim['idioma'])): ?><div class="muted">Idioma original: <?= escape_html($claim['idioma']) ?></div><?php endif; ?>
                        <?php if (!empty($claim['traduccion_es'])): ?><div class="muted">Traducción al español: <?= escape_html($claim['traduccion_es']) ?></div><?php endif; ?>
                        <?php if (!empty($claim['texto_literal'])): ?><div class="muted">Texto literal: “<?= escape_html($claim['texto_literal']) ?>”</div><?php endif; ?></td>
                    <td><?= escape_html($claim['estado_version']) ?></td>
                    <td><span class="badge <?= $suggested ? 'suggested' : '' ?>"><?= escape_html(evidence_label($claim['estado_evidencia'])) ?></span>
                        <div><?= escape_html(validity_label($claim['estado_vigencia'])) ?></div>
                        <?php if ($suggested): ?><strong>No es un hecho confirmado.</strong><?php endif; ?></td>
                    <td><?php if ($sourceScheme === 'http' || $sourceScheme === 'https'): ?>
                            <a href="<?= escape_html($claim['referencia']) ?>" target="_blank" rel="noopener noreferrer"><?= escape_html($claim['referencia']) ?></a>
                        <?php else: ?><?= escape_html($claim['referencia']) ?><?php endif; ?>
                        <div class="muted">Fecha del dato: <?= escape_html($claim['fecha_dato'] ?: 'sin fecha') ?></div>
                        <div class="muted">Fecha de consulta: <?= escape_html($claim['fecha_consulta']) ?></div>
                        <?php if ($claim['fuente_simulada']): ?>
                            <span class="badge demo">Fuente simulada</span>
                            <div><span class="badge demo">Estado ilustrativo: no confirma al cliente real</span></div>
                        <?php endif; ?></td>
                    <td><?php if ($claim['estado_version'] === 'ACTUAL'): ?>
                        <a href="afirmaciones.php?corregir=<?= escape_html($claim['afirmacion_id']) ?>">Corregir creando versión</a>
                    <?php elseif ($claim['sustituye_a_id'] !== null): ?>
                        Sustituye a #<?= escape_html($claim['sustituye_a_id']) ?>
                    <?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
