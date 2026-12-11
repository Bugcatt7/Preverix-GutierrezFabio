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
        <div class="catalog-grid catalog-grid-positions">
            <?php foreach ($positions as $position): ?>
                <article class="catalog-card">
                    <div class="catalog-card-heading">
                        <div>
                            <h3><?= escape_html($position['titulo_original']) ?></h3>
                            <?php if ($position['es_simulado']): ?><span class="badge demo">Simulado</span><?php endif; ?>
                        </div>
                        <span class="catalog-id">Cargo #<?= escape_html($position['cargo_id']) ?></span>
                    </div>
                    <div class="catalog-facts">
                        <div><span>Traducción</span><strong><?= escape_html($position['titulo_traducido'] ?: 'No registrada') ?></strong></div>
                        <div><span>Familia funcional</span><strong><?= escape_html($position['familia_funcional']) ?></strong></div>
                        <div><span>Nivel</span><strong><?= escape_html($position['nivel']) ?></strong></div>
                    </div>
                    <a class="button secondary catalog-action" href="detalle.php?tipo=CARGO&amp;sujeto_id=<?= escape_html($position['cargo_id']) ?>">Ver detalle e historial</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Personas (<?= count($people) ?>)</h2>
    <?php if ($people === []): ?>
        <p>No hay personas registradas.</p>
    <?php else: ?>
        <div class="catalog-grid catalog-grid-people">
            <?php foreach ($people as $person): ?>
                <article class="catalog-card person-card">
                    <div class="catalog-card-heading">
                        <div>
                            <h3><?= escape_html($person['nombre_mostrado']) ?></h3>
                            <?php if ($person['es_simulada']): ?><span class="badge demo">Simulado</span><?php endif; ?>
                        </div>
                        <span class="catalog-id">Persona #<?= escape_html($person['persona_id']) ?></span>
                    </div>
                    <a class="button secondary catalog-action" href="detalle.php?tipo=PERSONA&amp;sujeto_id=<?= escape_html($person['persona_id']) ?>">Ver detalle e historial</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
