<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$pdo = database();
$positions = $pdo->query(
    'SELECT cargo_id, titulo_original, titulo_traducido, familia_funcional, nivel, es_simulado
     FROM CARGO
     ORDER BY titulo_original, cargo_id'
)->fetchAll();
$people = $pdo->query(
    'SELECT persona_id, nombre_mostrado, es_simulada
     FROM PERSONA
     ORDER BY nombre_mostrado, persona_id'
)->fetchAll();

render_header('Detalles');
?>
<section class="panel">
    <p>Selecciona un cargo o una persona para consultar su ficha, vínculos, fuentes, fechas e historial de afirmaciones.</p>
    <h2>Cargos (<?= count($positions) ?>)</h2>
    <?php if ($positions === []): ?>
        <p>No hay cargos registrados.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table-positions">
            <thead><tr><th>Título original</th><th>Traducción</th><th>Familia funcional</th><th>Nivel</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($positions as $position): ?>
                <tr>
                    <td>
                        <?= escape_html($position['titulo_original']) ?>
                        <?php if ($position['es_simulado']): ?><span class="badge demo">Simulado</span><?php endif; ?>
                    </td>
                    <td><?= escape_html($position['titulo_traducido'] ?: 'No registrada') ?></td>
                    <td><?= escape_html($position['familia_funcional']) ?></td>
                    <td><?= escape_html($position['nivel']) ?></td>
                    <td><a class="button secondary" href="detalle.php?tipo=CARGO&amp;sujeto_id=<?= escape_html($position['cargo_id']) ?>">Ver detalle e historial</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Personas (<?= count($people) ?>)</h2>
    <?php if ($people === []): ?>
        <p>No hay personas registradas.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Persona</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($people as $person): ?>
                <tr>
                    <td>
                        <?= escape_html($person['nombre_mostrado']) ?>
                        <?php if ($person['es_simulada']): ?><span class="badge demo">Simulado</span><?php endif; ?>
                    </td>
                    <td><a class="button secondary" href="detalle.php?tipo=PERSONA&amp;sujeto_id=<?= escape_html($person['persona_id']) ?>">Ver detalle e historial</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
