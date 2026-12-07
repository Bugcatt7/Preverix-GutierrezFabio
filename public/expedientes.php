<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$pdo = database();
$errors = [];
$form = $_POST;
$editingId = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        post_only();
        verify_csrf_token();
        if (post_text('action', 'acción') !== 'save_expediente') {
            throw new InvalidArgumentException('La acción solicitada no es válida.');
        }

        $organizationId = post_integer('organizacion_id', 'organización');
        $organizationCheck = $pdo->prepare('SELECT 1 FROM ORGANIZACION WHERE organizacion_id = :id');
        $organizationCheck->execute(['id' => $organizationId]);
        if ($organizationCheck->fetchColumn() === false) {
            throw new InvalidArgumentException('Seleccione una organización existente.');
        }

        $fields = [
            'organizacion_id' => $organizationId,
            'pais' => post_text('pais', 'país', true, 100),
            'oferta' => post_text('oferta', 'oferta', true, 500),
            'ruta' => post_text('ruta', 'ruta'),
            'objetivo' => post_text('objetivo', 'objetivo'),
            'profundidad' => post_enum('profundidad', 'profundidad', ['BASICA', 'ESTANDAR', 'PROFUNDA']),
            'modo' => post_enum('modo', 'modo de investigación', ['DESDE_CERO', 'ACTUALIZAR']),
            'formato_reporte' => post_enum('formato_reporte', 'formato de reporte', ['PDF', 'HTML']),
        ];
        $aliasText = post_text('alias_texto', 'alias', false, 255);
        $aliasLanguage = $aliasText === '' ? '' : post_enum('alias_idioma', 'idioma del alias', ['ES', 'EN']);

        $submittedId = $_POST['expediente_id'] ?? '';
        $pdo->beginTransaction();
        if ($submittedId !== '') {
            if (!is_string($submittedId) && !is_int($submittedId)) {
                throw new InvalidArgumentException('El identificador del expediente no es válido.');
            }
            $validatedId = filter_var($submittedId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                throw new InvalidArgumentException('El identificador del expediente no es válido.');
            }

            $statement = $pdo->prepare(
                'UPDATE EXPEDIENTE
                 SET organizacion_id = :organizacion_id, pais = :pais, oferta = :oferta,
                     ruta = :ruta, objetivo = :objetivo, profundidad = :profundidad,
                     modo = :modo, formato_reporte = :formato_reporte
                 WHERE expediente_id = :expediente_id'
            );
            $statement->execute($fields + ['expediente_id' => (int) $validatedId]);
            if ($statement->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT 1 FROM EXPEDIENTE WHERE expediente_id = :id');
                $exists->execute(['id' => (int) $validatedId]);
                if ($exists->fetchColumn() === false) {
                    throw new InvalidArgumentException('El expediente seleccionado ya no existe.');
                }
            }
            $savedId = (int) $validatedId;
            $successMessage = 'Se guardaron los cambios del expediente #' . $savedId . '.';
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO EXPEDIENTE
                    (organizacion_id, pais, oferta, ruta, objetivo, profundidad, modo, formato_reporte)
                 VALUES
                    (:organizacion_id, :pais, :oferta, :ruta, :objetivo, :profundidad, :modo, :formato_reporte)'
            );
            $statement->execute($fields);
            $savedId = (int) $pdo->lastInsertId();
            $successMessage = 'Expediente creado con identificador #' . $savedId . '.';
        }

        if ($aliasText !== '') {
            $aliasCheck = $pdo->prepare(
                'SELECT 1 FROM ALIAS_ORGANIZACION
                 WHERE organizacion_id = :organizacion_id AND idioma = :idioma AND alias_texto = :alias_texto'
            );
            $aliasCheck->execute([
                'organizacion_id' => $organizationId,
                'idioma' => $aliasLanguage,
                'alias_texto' => $aliasText,
            ]);
            if ($aliasCheck->fetchColumn() !== false) {
                throw new InvalidArgumentException('Ese alias ya está registrado para la organización y el idioma seleccionados.');
            }

            $aliasInsert = $pdo->prepare(
                'INSERT INTO ALIAS_ORGANIZACION (organizacion_id, alias_texto, idioma)
                 VALUES (:organizacion_id, :alias_texto, :idioma)'
            );
            $aliasInsert->execute([
                'organizacion_id' => $organizationId,
                'alias_texto' => $aliasText,
                'idioma' => $aliasLanguage,
            ]);
            $successMessage .= ' Alias ' . $aliasLanguage . ' agregado a la organización.';
        }

        $pdo->commit();
        set_flash('success', $successMessage);
        redirect_to('expedientes.php?id=' . $savedId);
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('PREVERIX expediente: ' . $exception->getMessage());
        $errors[] = 'No se pudo guardar el expediente en la base de datos. Revise el registro local del servidor.';
    }
}

$organizations = $pdo->query(
    'SELECT o.organizacion_id, o.razon_social, o.nombre_comercial,
            GROUP_CONCAT(CONCAT(a.alias_texto, \' (\', a.idioma, \')\') ORDER BY a.idioma SEPARATOR \', \') AS alias_textos
     FROM ORGANIZACION o
     LEFT JOIN ALIAS_ORGANIZACION a ON a.organizacion_id = o.organizacion_id
     GROUP BY o.organizacion_id, o.razon_social, o.nombre_comercial
     ORDER BY o.razon_social'
)->fetchAll();

$selectedId = $_GET['id'] ?? '';
if ($selectedId !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $validatedId = is_string($selectedId) ? filter_var($selectedId, FILTER_VALIDATE_INT) : false;
    if ($validatedId === false || $validatedId < 1) {
        $errors[] = 'El identificador del expediente no es válido.';
    } else {
        $statement = $pdo->prepare('SELECT * FROM EXPEDIENTE WHERE expediente_id = :id');
        $statement->execute(['id' => (int) $validatedId]);
        $editing = $statement->fetch();
        if ($editing === false) {
            $errors[] = 'No se encontró el expediente seleccionado.';
        } else {
            $form = $editing;
            $editingId = (int) $editing['expediente_id'];
        }
    }
}

$expedientes = $pdo->query(
    'SELECT e.expediente_id, e.pais, e.oferta, e.profundidad, e.modo,
            e.formato_reporte, e.ruta, e.objetivo, o.razon_social
     FROM EXPEDIENTE e
     JOIN ORGANIZACION o ON o.organizacion_id = e.organizacion_id
     ORDER BY e.expediente_id DESC'
)->fetchAll();

$routeOptions = [
    'R00' => 'R00 · Conocer la organización',
    'R01' => 'R01 · Avanzar hacia la primera cotización',
    'R00 y luego R01' => 'R00 y luego R01 · De apertura a primera cotización',
];
$currentRoute = (string) ($form['ruta'] ?? '');
$currentOrganizationId = (string) ($form['organizacion_id'] ?? '');
if ($currentOrganizationId === '' && count($organizations) === 1) {
    $currentOrganizationId = (string) $organizations[0]['organizacion_id'];
}

render_header('Expedientes');
render_errors($errors);
?>
<section class="panel expediente-form-panel">
    <h2><?= $editingId === null ? 'Crear expediente' : 'Editar expediente #' . escape_html($editingId) ?></h2>
    <p>Los campos marcados son obligatorios. El formulario conserva las decisiones de trabajo al volver a abrir el expediente.</p>
    <form method="post" action="expedientes.php<?= $editingId === null ? '' : '?id=' . $editingId ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_expediente">
        <?php if ($editingId !== null): ?>
            <input type="hidden" name="expediente_id" value="<?= escape_html($editingId) ?>">
        <?php endif; ?>
        <fieldset class="expediente-step">
            <legend>Cliente y oferta</legend>
            <div class="form-grid">
                <label>Organización objetivo *
                    <select name="organizacion_id" required>
                        <option value="">Seleccione una organización</option>
                        <?php foreach ($organizations as $organization): ?>
                            <?php $organizationId = (string) $organization['organizacion_id']; ?>
                            <option value="<?= escape_html($organizationId) ?>" <?= $currentOrganizationId === $organizationId ? 'selected' : '' ?>>
                                <?= escape_html($organization['razon_social']) ?><?= $organization['nombre_comercial'] !== $organization['razon_social'] ? ' · ' . escape_html($organization['nombre_comercial']) : '' ?><?= $organization['alias_textos'] ? ' · Alias: ' . escape_html($organization['alias_textos']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Agregar alias (opcional)
                    <input name="alias_texto" maxlength="255" value="<?= escape_html($form['alias_texto'] ?? '') ?>" placeholder="No reemplaza el nombre oficial">
                </label>
                <label>Idioma del alias
                    <select name="alias_idioma">
                        <option value="ES" <?= ($form['alias_idioma'] ?? 'ES') === 'ES' ? 'selected' : '' ?>>Español (ES)</option>
                        <option value="EN" <?= ($form['alias_idioma'] ?? '') === 'EN' ? 'selected' : '' ?>>Inglés (EN)</option>
                    </select>
                </label>
                <label>País *
                    <input name="pais" maxlength="100" required value="<?= escape_html($form['pais'] ?? '') ?>">
                </label>
                <label class="wide">Oferta *
                    <input name="oferta" maxlength="500" required value="<?= escape_html($form['oferta'] ?? '') ?>" placeholder="Productos FRP/PRFV: rejillas, plataformas y tuberías">
                </label>
            </div>
        </fieldset>
        <fieldset class="expediente-step">
            <legend>Ruta y objetivo</legend>
            <div class="form-grid">
                <label>Ruta activa *
                    <select name="ruta" required>
                        <option value="" <?= $currentRoute === '' ? 'selected' : '' ?>>Seleccione una ruta</option>
                        <?php if ($currentRoute !== '' && !array_key_exists($currentRoute, $routeOptions)): ?>
                            <option value="<?= escape_html($currentRoute) ?>" selected>Ruta actual registrada</option>
                        <?php endif; ?>
                        <?php foreach ($routeOptions as $routeValue => $routeLabel): ?>
                            <option value="<?= escape_html($routeValue) ?>" <?= $currentRoute === $routeValue ? 'selected' : '' ?>><?= escape_html($routeLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="wide">Objetivo *
                    <textarea name="objetivo" rows="3" required placeholder="Identificar con evidencia un cargo o canal pertinente para abrir la cuenta y avanzar hacia la primera solicitud de cotización."><?= escape_html($form['objetivo'] ?? '') ?></textarea>
                </label>
            </div>
        </fieldset>
        <fieldset class="expediente-step">
            <legend>Decisiones de trabajo</legend>
            <div class="form-grid">
                <label>Profundidad *
                    <select name="profundidad" required>
                        <?php foreach (['BASICA' => 'Básica', 'ESTANDAR' => 'Estándar', 'PROFUNDA' => 'Profunda'] as $value => $label): ?>
                            <option value="<?= escape_html($value) ?>" <?= ($form['profundidad'] ?? 'ESTANDAR') === $value ? 'selected' : '' ?>><?= escape_html($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Modo de investigación *
                    <select name="modo" required>
                        <?php foreach (['DESDE_CERO' => 'Desde cero', 'ACTUALIZAR' => 'Actualizar expediente'] as $value => $label): ?>
                            <option value="<?= escape_html($value) ?>" <?= ($form['modo'] ?? 'DESDE_CERO') === $value ? 'selected' : '' ?>><?= escape_html($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Formato de reporte *
                    <select name="formato_reporte" required>
                        <?php foreach (['PDF' => 'PDF', 'HTML' => 'HTML'] as $value => $label): ?>
                            <option value="<?= escape_html($value) ?>" <?= ($form['formato_reporte'] ?? 'PDF') === $value ? 'selected' : '' ?>><?= escape_html($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
        </fieldset>
        <div class="expediente-controls">
            <button type="submit"><?= $editingId === null ? 'Crear expediente' : 'Guardar cambios' ?></button>
            <?php if ($editingId !== null): ?><a class="button secondary" href="expedientes.php">Cancelar edición</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="panel">
    <h2>Expedientes registrados</h2>
    <?php if ($expedientes === []): ?>
        <p>Aún no hay expedientes.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table-expedientes">
            <thead><tr><th>ID</th><th>Organización</th><th>Oferta</th><th>País</th><th>Ruta y objetivo</th><th>Decisiones de trabajo</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($expedientes as $expediente): ?>
                <tr>
                    <td>#<?= escape_html($expediente['expediente_id']) ?></td>
                    <td><?= escape_html($expediente['razon_social']) ?></td>
                    <td><?= escape_html($expediente['oferta']) ?></td>
                    <td><?= escape_html($expediente['pais']) ?></td>
                    <td><strong>Ruta:</strong> <?= nl2br(escape_html($expediente['ruta'])) ?><br><strong>Objetivo:</strong> <?= nl2br(escape_html($expediente['objetivo'])) ?></td>
                    <td><?= escape_html($expediente['profundidad']) ?> · <?= escape_html($expediente['modo']) ?> · <?= escape_html($expediente['formato_reporte']) ?></td>
                    <td><a href="expedientes.php?id=<?= escape_html($expediente['expediente_id']) ?>">Abrir / editar</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
