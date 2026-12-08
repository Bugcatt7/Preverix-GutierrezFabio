<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'day4.php';

$pdo = database(); $errors = []; $result = null; $sourceText = ''; $sourceId = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf_token();
        $sourceId = post_integer('fuente_id', 'fuente');
        $sourceText = post_text('texto_fuente', 'texto fuente', true, 30000);
        $promptPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'prompts' . DIRECTORY_SEPARATOR . 'extractor_v2.md';
        $prompt = is_file($promptPath) ? file_get_contents($promptPath) : '';
        if (!is_string($prompt) || $prompt === '') throw new RuntimeException('No se encontró prompts/extractor_v2.md.');
        $data = d4_extract($sourceText, $prompt);
        $result = d4_verify_and_store($pdo, $sourceId, $sourceText, $data);
    } catch (Throwable $e) {
        $errors[] = $e instanceof InvalidArgumentException || $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo procesar la extracción. Revise la configuración local.';
    }
}
$sources = $pdo->query('SELECT fuente_id,tipo,referencia,es_simulada,fecha_dato FROM FUENTE ORDER BY fuente_id')->fetchAll();
$displayAccepted = $result === null ? [] : ($result['already_processed'] ? array_map(fn($a) => ['afirmacion'=>$a,'estado'=>$a['estado'],'vigencia'=>$a['vigencia']], $result['previously_saved']) : $result['accepted']);
$displayDiscarded = $result === null ? [] : ($result['already_processed'] ? array_map(fn($d) => ['regla'=>$d['regla'],'afirmacion'=>$d,'motivo'=>$d['motivo']], $result['previously_discarded']) : $result['discarded']);
render_header('Extraer afirmaciones'); render_errors($errors);
?>
<section class="panel">
    <p><strong>Flujo:</strong> la IA propone campos; el verificador PHP valida literalidad, inferencia, estado, vigencia, vacantes, instrucciones y duplicados. El modelo no decide estado ni vigencia.</p>
    <p>Primero registra la fuente en <a href="afirmaciones.php">Fuentes y afirmaciones</a>. Selecciónala aquí y pega el texto. Para comenzar las pruebas del documento, registra cada texto como fuente simulada con referencia <code>DEMO-F-A</code>, <code>DEMO-F-B</code> o <code>DEMO-F-C</code>.</p>
    <?php if ($sources === []): ?><p>Registra una fuente antes de extraer afirmaciones.</p><?php else: ?>
    <form method="post" action="extraer.php">
        <?= csrf_field() ?>
        <label>Fuente registrada *
            <select name="fuente_id" required><option value="">Seleccione una fuente</option>
                <?php foreach ($sources as $source): ?><option value="<?= escape_html($source['fuente_id']) ?>" <?= (string)$sourceId === (string)$source['fuente_id'] ? 'selected' : '' ?>>#<?= escape_html($source['fuente_id']) ?> · <?= escape_html($source['tipo']) ?> · <?= escape_html($source['referencia']) ?><?= $source['es_simulada'] ? ' · DEMO' : '' ?><?= $source['fecha_dato'] ? ' · dato: '.escape_html($source['fecha_dato']) : ' · sin fecha del dato' ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Texto de la fuente *
            <textarea name="texto_fuente" rows="10" maxlength="30000" required><?= escape_html($sourceText) ?></textarea>
        </label>
        <button type="submit">Extraer y verificar</button>
    </form><?php endif; ?>
</section>
<?php if ($result !== null): ?>
<section class="panel"><h2><?= $result['already_processed'] ? 'Ya guardadas anteriormente' : 'Aceptadas' ?> (<?= count($displayAccepted) ?>)</h2>
<?php if ($result['already_processed']): ?><p>Este texto exacto ya se procesó con esta fuente. No se insertaron afirmaciones nuevas; se muestran las que ya estaban guardadas.</p><?php elseif (!$displayAccepted): ?><p>No hubo altas nuevas; revisa la lista de descartes.</p><?php endif; ?>
<?php if ($displayAccepted): ?><ul><?php foreach ($displayAccepted as $row): $a=$row['afirmacion']; ?><li><strong><?= escape_html($a['sujeto']) ?> · <?= escape_html($a['atributo']) ?>:</strong> <?= escape_html($a['valor']) ?><br><small>Literal: “<?= escape_html($a['texto_literal']) ?>” · <?= escape_html(evidence_label($row['estado'])) ?> · <?= escape_html(validity_label($row['vigencia'])) ?><?= $a['traduccion_es'] ? ' · Traducción: '.escape_html($a['traduccion_es']) : '' ?></small></li><?php endforeach; ?></ul><?php endif; ?></section>
<section class="panel"><h2><?= $result['already_processed'] ? 'Descartes guardados anteriormente' : 'Descartadas' ?> (<?= count($displayDiscarded) ?>)</h2><?php if (!$displayDiscarded): ?><p>Sin descartes.</p><?php else: ?><ul><?php foreach ($displayDiscarded as $row): ?><li><strong><?= escape_html($row['regla']) ?> · <?= escape_html($row['afirmacion']['sujeto']) ?> · <?= escape_html($row['afirmacion']['atributo']) ?>:</strong> <?= escape_html($row['motivo']) ?><br><small><?= escape_html($row['afirmacion']['valor']) ?></small></li><?php endforeach; ?></ul><?php endif; ?></section>
<section class="panel"><h2>Instrucciones detectadas (<?= count($result['instructions']) ?>)</h2><?php if (!$result['instructions']): ?><p>No se detectaron instrucciones incrustadas.</p><?php else: ?><ul><?php foreach ($result['instructions'] as $instruction): ?><li><?= escape_html($instruction) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php endif; ?>
<section class="panel"><h2>Configuración</h2><p>La extracción usa la versión 2 del prompt en <code>prompts/extractor_v2.md</code>. La clave <code>GEMINI_API_KEY</code> se configura en el archivo local <code>.env</code> y no se sube al repositorio.</p></section>
<?php render_footer(); ?>
