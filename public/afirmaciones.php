<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$pdo = database();
$errors = [];
$form = $_POST;
$correction = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        post_only();
        verify_csrf_token();
        $action = post_text('action', 'acción');
        if ($action === 'create_source') {
            $type = post_text('tipo', 'tipo de fuente', true, 50);
            $reference = post_text('referencia', 'referencia', true, 2048);
            $author = post_text('autor', 'autor', false, 255);
            $section = post_text('seccion', 'sección', false, 255);
            $simulatedFlag = $_POST['es_simulada'] ?? null;
            if ($simulatedFlag !== null && $simulatedFlag !== '1') {
                throw new InvalidArgumentException('La marca de fuente demostrativa no tiene un valor válido.');
            }
            $isSimulated = $simulatedFlag === '1';
            if ($isSimulated && strpos($reference, 'DEMO-') !== 0) {
                throw new InvalidArgumentException('Una fuente demostrativa debe usar una referencia que comience por DEMO-.');
            }
            $dataDate = optional_date(post_text('fecha_dato', 'fecha del dato', false), 'La fecha del dato');
            $consultedAt = required_datetime_local(post_text('fecha_consulta', 'fecha de consulta'), 'La fecha de consulta');
            $canonicalOrigin = post_text('origen_canonico', 'origen canónico', false, 255);

            $statement = $pdo->prepare(
                'INSERT INTO FUENTE
                    (tipo, referencia, autor, seccion, es_simulada, fecha_dato, fecha_consulta, origen_canonico)
                 VALUES
                    (:tipo, :referencia, :autor, :seccion, :es_simulada, :fecha_dato, :fecha_consulta, :origen_canonico)'
            );
            $statement->execute([
                'tipo' => $type,
                'referencia' => $reference,
                'autor' => $author !== '' ? $author : null,
                'seccion' => $section !== '' ? $section : null,
                'es_simulada' => $isSimulated ? 1 : 0,
                'fecha_dato' => $dataDate,
                'fecha_consulta' => $consultedAt,
                'origen_canonico' => $canonicalOrigin !== '' ? $canonicalOrigin : null,
            ]);
            $sourceId = (int) $pdo->lastInsertId();
            set_flash('success', 'Fuente registrada con identificador #' . $sourceId . '.');
            redirect_to('afirmaciones.php?fuente_id=' . $sourceId);
        }

        if ($action === 'create_claim') {
            $subjectReference = post_text('sujeto', 'sujeto');
            $subjectParts = explode(':', $subjectReference, 2);
            if (count($subjectParts) !== 2 || !in_array($subjectParts[0], ['ORGANIZACION', 'CARGO', 'PERSONA'], true)) {
                throw new InvalidArgumentException('Seleccione un sujeto existente.');
            }
            $parsedSubjectId = filter_var($subjectParts[1], FILTER_VALIDATE_INT);
            if ($parsedSubjectId === false || $parsedSubjectId < 1) {
                throw new InvalidArgumentException('Seleccione un sujeto existente.');
            }
            $subjectType = $subjectParts[0];
            $subjectId = (int) $parsedSubjectId;
            $attribute = post_text('atributo', 'atributo', true, 100);
            $value = post_text('valor', 'valor');
            $sourceId = post_integer('fuente_id', 'fuente');
            $evidenceStatus = post_enum('estado_evidencia', 'estado de evidencia', EVIDENCE_STATUSES);
            $validityStatus = post_enum('estado_vigencia', 'estado de vigencia', VALIDITY_STATUSES);

            if (!subject_exists($pdo, $subjectType, $subjectId)) {
                throw new InvalidArgumentException('El sujeto seleccionado no existe.');
            }
            if (!source_exists($pdo, $sourceId)) {
                throw new InvalidArgumentException('Seleccione una fuente registrada y válida.');
            }

            $statement = $pdo->prepare(
                'INSERT INTO AFIRMACION
                    (sujeto_tipo, sujeto_id, atributo, valor, fuente_id, estado_evidencia, estado_vigencia, version, sustituye_a_id, estado_version)
                 VALUES
                    (:sujeto_tipo, :sujeto_id, :atributo, :valor, :fuente_id, :estado_evidencia, :estado_vigencia, 1, NULL, \'ACTUAL\')'
            );
            $statement->execute([
                'sujeto_tipo' => $subjectType,
                'sujeto_id' => $subjectId,
                'atributo' => $attribute,
                'valor' => $value,
                'fuente_id' => $sourceId,
                'estado_evidencia' => $evidenceStatus,
                'estado_vigencia' => $validityStatus,
            ]);
            $claimId = (int) $pdo->lastInsertId();
            set_flash('success', 'Afirmación #' . $claimId . ' registrada con fuente #' . $sourceId . '.');
            redirect_to('detalle.php?tipo=' . rawurlencode($subjectType) . '&sujeto_id=' . $subjectId);
        }

        if ($action === 'correct_claim') {
            $claimId = post_integer('afirmacion_id', 'afirmación');
            $value = post_text('valor', 'nuevo valor');
            $sourceId = post_integer('fuente_id', 'fuente');
            $evidenceStatus = post_enum('estado_evidencia', 'estado de evidencia', EVIDENCE_STATUSES);
            $validityStatus = post_enum('estado_vigencia', 'estado de vigencia', VALIDITY_STATUSES);
            if (!source_exists($pdo, $sourceId)) {
                throw new InvalidArgumentException('Seleccione una fuente registrada y válida.');
            }

            $pdo->beginTransaction();
            $currentStatement = $pdo->prepare(
                'SELECT * FROM AFIRMACION
                 WHERE afirmacion_id = :id AND estado_version = \'ACTUAL\'
                 FOR UPDATE'
            );
            $currentStatement->execute(['id' => $claimId]);
            $current = $currentStatement->fetch();
            if ($current === false) {
                throw new InvalidArgumentException('La afirmación ya fue reemplazada o no existe. Recargue el detalle antes de corregir.');
            }

            $logicalCurrentStatement = $pdo->prepare(
                'SELECT afirmacion_id FROM AFIRMACION
                 WHERE sujeto_tipo = :sujeto_tipo AND sujeto_id = :sujeto_id
                   AND atributo = :atributo AND estado_version = \'ACTUAL\'
                 FOR UPDATE'
            );
            $logicalCurrentStatement->execute([
                'sujeto_tipo' => $current['sujeto_tipo'],
                'sujeto_id' => $current['sujeto_id'],
                'atributo' => $current['atributo'],
            ]);
            $logicalCurrentId = $logicalCurrentStatement->fetchColumn();
            if ((int) $logicalCurrentId !== $claimId) {
                throw new InvalidArgumentException('Existe una versión actual más reciente; no se modificó ningún dato.');
            }

            $replaceStatement = $pdo->prepare(
                'UPDATE AFIRMACION SET estado_version = \'REEMPLAZADA\'
                 WHERE afirmacion_id = :id AND estado_version = \'ACTUAL\''
            );
            $replaceStatement->execute(['id' => $claimId]);
            if ($replaceStatement->rowCount() !== 1) {
                throw new InvalidArgumentException('No se pudo marcar la versión anterior como reemplazada.');
            }

            $newVersion = (int) $current['version'] + 1;
            $insertStatement = $pdo->prepare(
                'INSERT INTO AFIRMACION
                    (sujeto_tipo, sujeto_id, atributo, valor, fuente_id, estado_evidencia, estado_vigencia, version, sustituye_a_id, estado_version)
                 VALUES
                    (:sujeto_tipo, :sujeto_id, :atributo, :valor, :fuente_id, :estado_evidencia, :estado_vigencia, :version, :sustituye_a_id, \'ACTUAL\')'
            );
            $insertStatement->execute([
                'sujeto_tipo' => $current['sujeto_tipo'],
                'sujeto_id' => $current['sujeto_id'],
                'atributo' => $current['atributo'],
                'valor' => $value,
                'fuente_id' => $sourceId,
                'estado_evidencia' => $evidenceStatus,
                'estado_vigencia' => $validityStatus,
                'version' => $newVersion,
                'sustituye_a_id' => $claimId,
            ]);
            $newClaimId = (int) $pdo->lastInsertId();
            $pdo->commit();
            set_flash('success', 'Corrección guardada como versión ' . $newVersion . ' (afirmación #' . $newClaimId . '). La versión anterior se conserva.');
            redirect_to('detalle.php?tipo=' . rawurlencode($current['sujeto_tipo']) . '&sujeto_id=' . (int) $current['sujeto_id']);
        }

        throw new InvalidArgumentException('La acción solicitada no es válida.');
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('PREVERIX afirmaciones: ' . $exception->getMessage());
        $errors[] = 'No se pudo guardar el registro. Revise que los datos cumplan las restricciones y consulte el registro local del servidor.';
    }
}

$sources = $pdo->query(
    'SELECT fuente_id, tipo, referencia, es_simulada, fecha_dato, fecha_consulta
     FROM FUENTE ORDER BY fecha_consulta DESC, fuente_id DESC'
)->fetchAll();
$organizations = $pdo->query('SELECT organizacion_id, razon_social FROM ORGANIZACION ORDER BY razon_social')->fetchAll();
$roles = $pdo->query('SELECT cargo_id, codigo, titulo_original, es_simulado FROM CARGO ORDER BY titulo_original')->fetchAll();
$people = $pdo->query('SELECT persona_id, identificador, nombre_mostrado, es_simulada FROM PERSONA ORDER BY nombre_mostrado')->fetchAll();
$currentClaims = $pdo->query(
    'SELECT a.afirmacion_id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.version,
            COALESCE(c.titulo_original, p.nombre_mostrado, o.nombre_comercial) AS sujeto_nombre
     FROM AFIRMACION a
     LEFT JOIN CARGO c ON a.sujeto_tipo = \'CARGO\' AND c.cargo_id = a.sujeto_id
     LEFT JOIN PERSONA p ON a.sujeto_tipo = \'PERSONA\' AND p.persona_id = a.sujeto_id
     LEFT JOIN ORGANIZACION o ON a.sujeto_tipo = \'ORGANIZACION\' AND o.organizacion_id = a.sujeto_id
     WHERE a.estado_version = \'ACTUAL\'
     ORDER BY sujeto_nombre, a.atributo'
)->fetchAll();

$selectedSourceId = $_GET['fuente_id'] ?? ($_POST['fuente_id'] ?? '');
if (!is_string($selectedSourceId) || ($selectedSourceId !== '' && filter_var($selectedSourceId, FILTER_VALIDATE_INT) === false)) {
    $selectedSourceId = '';
}
$selectedSubject = $_POST['sujeto'] ?? '';
if (!is_string($selectedSubject)) {
    $selectedSubject = '';
}
$correctionId = $_GET['corregir'] ?? '';
if ($correctionId !== '') {
    $validatedCorrectionId = is_string($correctionId) ? filter_var($correctionId, FILTER_VALIDATE_INT) : false;
    if ($validatedCorrectionId === false || $validatedCorrectionId < 1) {
        $errors[] = 'El identificador de afirmación a corregir no es válido.';
    } else {
        $correctionStatement = $pdo->prepare(
            'SELECT a.afirmacion_id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor,
                    a.estado_evidencia, a.estado_vigencia, a.version,
                    COALESCE(c.titulo_original, p.nombre_mostrado, o.nombre_comercial) AS sujeto_nombre
             FROM AFIRMACION a
             LEFT JOIN CARGO c ON a.sujeto_tipo = \'CARGO\' AND c.cargo_id = a.sujeto_id
             LEFT JOIN PERSONA p ON a.sujeto_tipo = \'PERSONA\' AND p.persona_id = a.sujeto_id
             LEFT JOIN ORGANIZACION o ON a.sujeto_tipo = \'ORGANIZACION\' AND o.organizacion_id = a.sujeto_id
             WHERE a.afirmacion_id = :id AND a.estado_version = \'ACTUAL\''
        );
        $correctionStatement->execute(['id' => (int) $validatedCorrectionId]);
        $correction = $correctionStatement->fetch() ?: null;
        if ($correction === null) {
            $errors[] = 'La afirmación ya no está actual o no existe; no se puede corregir.';
        }
    }
}

render_header('Fuentes y afirmaciones');
render_errors($errors);
?>
<section class="panel">
    <h2>Registrar fuente</h2>
    <p>La fecha de consulta es obligatoria; la fecha del dato puede quedar vacía. No ingrese correo ni teléfono personal.</p>
    <form method="post" action="afirmaciones.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_source">
        <div class="form-grid">
            <label>Tipo *
                <input name="tipo" maxlength="50" required value="<?= escape_html($form['tipo'] ?? '') ?>" placeholder="WEB_OFICIAL">
            </label>
            <label>Referencia *
                <input name="referencia" maxlength="2048" required value="<?= escape_html($form['referencia'] ?? '') ?>" placeholder="URL o identificador de fuente">
            </label>
            <label>Autor
                <input name="autor" maxlength="255" value="<?= escape_html($form['autor'] ?? '') ?>">
            </label>
            <label>Sección
                <input name="seccion" maxlength="255" value="<?= escape_html($form['seccion'] ?? '') ?>">
            </label>
            <label>Fecha del dato
                <input type="date" name="fecha_dato" value="<?= escape_html($form['fecha_dato'] ?? '') ?>">
            </label>
            <label>Fecha de consulta *
                <input type="datetime-local" name="fecha_consulta" required value="<?= escape_html($form['fecha_consulta'] ?? date('Y-m-d\TH:i')) ?>">
            </label>
            <label>Origen canónico
                <input name="origen_canonico" maxlength="255" value="<?= escape_html($form['origen_canonico'] ?? '') ?>" placeholder="Ayuda a reconocer republicaciones">
            </label>
            <label class="check"><input type="checkbox" name="es_simulada" value="1" <?= isset($form['es_simulada']) ? 'checked' : '' ?>> Fuente simulada</label>
        </div>
        <button type="submit">Registrar fuente</button>
    </form>
</section>

<section class="panel">
    <h2>Registrar afirmación</h2>
    <?php if ($sources === []): ?><p>Primero registre una fuente. No se puede guardar una afirmación sin fuente.</p><?php else: ?>
    <form method="post" action="afirmaciones.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_claim">
        <div class="form-grid">
            <label>Sujeto *
                <select name="sujeto" required>
                    <option value="">Seleccione un registro</option>
                    <optgroup label="Organizaciones"><?php foreach ($organizations as $item): ?><?php $optionValue = 'ORGANIZACION:' . $item['organizacion_id']; ?><option value="<?= escape_html($optionValue) ?>" <?= $selectedSubject === $optionValue ? 'selected' : '' ?>><?= escape_html($item['razon_social']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Cargos"><?php foreach ($roles as $item): ?><?php $optionValue = 'CARGO:' . $item['cargo_id']; ?><option value="<?= escape_html($optionValue) ?>" <?= $selectedSubject === $optionValue ? 'selected' : '' ?>><?= escape_html($item['titulo_original']) ?><?= $item['es_simulado'] ? ' · DEMOSTRACIÓN' : '' ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Personas"><?php foreach ($people as $item): ?><?php $optionValue = 'PERSONA:' . $item['persona_id']; ?><option value="<?= escape_html($optionValue) ?>" <?= $selectedSubject === $optionValue ? 'selected' : '' ?>><?= escape_html($item['nombre_mostrado']) ?><?= $item['es_simulada'] ? ' · DEMOSTRACIÓN' : '' ?></option><?php endforeach; ?></optgroup>
                </select>
                <small>El tipo de sujeto debe corresponder al registro seleccionado.</small>
            </label>
            <label>Atributo *
                <input name="atributo" maxlength="100" required value="<?= escape_html($form['atributo'] ?? '') ?>" placeholder="titulo_original">
            </label>
            <label>Fuente *
                <select name="fuente_id" required>
                    <option value="">Seleccione una fuente</option>
                    <?php foreach ($sources as $source): ?>
                        <option value="<?= escape_html($source['fuente_id']) ?>" <?= (string) $source['fuente_id'] === $selectedSourceId ? 'selected' : '' ?>>
                            #<?= escape_html($source['fuente_id']) ?> · <?= escape_html($source['tipo']) ?> · <?= escape_html($source['referencia']) ?><?= $source['es_simulada'] ? ' · Simulado' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="wide">Valor *
                <textarea name="valor" rows="4" required><?= escape_html($form['valor'] ?? '') ?></textarea>
            </label>
            <label>Estado de evidencia *
                <select name="estado_evidencia" required>
                    <?php foreach (EVIDENCE_STATUSES as $status): ?><option value="<?= escape_html($status) ?>" <?= ($form['estado_evidencia'] ?? 'PENDIENTE_O_EN_CONFLICTO') === $status ? 'selected' : '' ?>><?= escape_html(evidence_label($status)) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Estado de vigencia *
                <select name="estado_vigencia" required>
                    <?php foreach (VALIDITY_STATUSES as $status): ?><option value="<?= escape_html($status) ?>" <?= ($form['estado_vigencia'] ?? 'VIGENCIA_PENDIENTE') === $status ? 'selected' : '' ?>><?= escape_html(validity_label($status)) ?></option><?php endforeach; ?>
                </select>
            </label>
        </div>
        <button type="submit">Guardar afirmación con fuente</button>
    </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Corregir una afirmación (nueva versión)</h2>
    <?php if ($correction !== null): ?>
        <p>Se creará una nueva versión de <strong><?= escape_html($correction['sujeto_nombre']) ?> · <?= escape_html($correction['atributo']) ?></strong>. El valor anterior se conservará en el historial.</p>
        <form method="post" action="afirmaciones.php?corregir=<?= escape_html($correction['afirmacion_id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="correct_claim">
            <input type="hidden" name="afirmacion_id" value="<?= escape_html($correction['afirmacion_id']) ?>">
            <div class="form-grid">
                <label class="wide">Valor actual (versión <?= escape_html($correction['version']) ?>)
                    <textarea rows="3" readonly><?= escape_html($correction['valor']) ?></textarea>
                </label>
                <label class="wide">Nuevo valor *
                    <textarea name="valor" rows="4" required><?= escape_html($form['valor'] ?? '') ?></textarea>
                </label>
                <label>Fuente nueva *
                    <select name="fuente_id" required><option value="">Seleccione una fuente</option>
                        <?php foreach ($sources as $source): ?><option value="<?= escape_html($source['fuente_id']) ?>"><?= escape_html($source['tipo']) ?> · <?= escape_html($source['referencia']) ?><?= $source['es_simulada'] ? ' · Simulado' : '' ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Estado de evidencia *
                    <select name="estado_evidencia" required><?php foreach (EVIDENCE_STATUSES as $status): ?><option value="<?= escape_html($status) ?>" <?= ($form['estado_evidencia'] ?? $correction['estado_evidencia']) === $status ? 'selected' : '' ?>><?= escape_html(evidence_label($status)) ?></option><?php endforeach; ?></select>
                </label>
                <label>Estado de vigencia *
                    <select name="estado_vigencia" required><?php foreach (VALIDITY_STATUSES as $status): ?><option value="<?= escape_html($status) ?>" <?= ($form['estado_vigencia'] ?? $correction['estado_vigencia']) === $status ? 'selected' : '' ?>><?= escape_html(validity_label($status)) ?></option><?php endforeach; ?></select>
                </label>
            </div>
            <button type="submit">Guardar como nueva versión</button>
        </form>
    <?php else: ?>
        <p>Abra el detalle de una afirmación actual y elija «Corregir creando versión». Las afirmaciones reemplazadas permanecen consultables.</p>
        <?php if ($currentClaims !== []): ?>
            <ul><?php foreach (array_slice($currentClaims, 0, 10) as $claim): ?>
                <li><a href="afirmaciones.php?corregir=<?= escape_html($claim['afirmacion_id']) ?>"><?= escape_html($claim['sujeto_nombre']) ?> · <?= escape_html($claim['atributo']) ?> (v<?= escape_html($claim['version']) ?>)</a></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Fuentes registradas (<?= count($sources) ?>)</h2>
    <?php if ($sources === []): ?><p>No hay fuentes registradas.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>ID / tipo</th><th>Referencia</th><th>Fecha del dato</th><th>Fecha de consulta</th><th></th></tr></thead><tbody>
            <?php foreach ($sources as $source): ?><tr>
                <td>#<?= escape_html($source['fuente_id']) ?> · <?= escape_html($source['tipo']) ?><?= $source['es_simulada'] ? '<span class="badge demo">Simulado</span>' : '' ?></td>
                <td><?= escape_html($source['referencia']) ?></td>
                <td><?= escape_html($source['fecha_dato'] ?: 'Sin fecha') ?></td>
                <td><?= escape_html($source['fecha_consulta']) ?></td>
                <td><a href="afirmaciones.php?fuente_id=<?= escape_html($source['fuente_id']) ?>">Usar fuente</a></td>
            </tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
