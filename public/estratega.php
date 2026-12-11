<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'day5.php';
$audit = d5_audit(database());

render_header('Estratega R01');
echo '<link rel="stylesheet" href="assets/day5.css">';
?>
<section class="panel d5-map-panel" aria-labelledby="d5-map-title">
    <h2 id="d5-map-title">Matriz familia &times; nivel</h2>
    <p class="muted">Mapa actual del expediente: nueve celdas. Abre cada tarjeta para ver cargos, afirmaciones y tareas de verificación.</p>
    <div class="d5-map">
        <?php foreach (D5_FAMILIES as $family): ?>
            <section class="d5-row">
                <h3><?= escape_html($family) ?></h3>
                <div class="d5-cells">
                    <?php foreach (D5_LEVELS as $level): ?>
                        <?php
                        $cell = null;
                        foreach ($audit['celdas'] as $candidate) {
                            if ($candidate['familia'] === $family && $candidate['nivel'] === $level) {
                                $cell = $candidate;
                                break;
                            }
                        }
                        if ($cell === null) continue;
                        $stateClass = match ($cell['estado']) {
                            'Con evidencia del cliente' => 'd5-con-evidencia-del-cliente',
                            'Evidencia parcial' => 'd5-evidencia-parcial',
                            'Solo sugerida' => 'd5-solo-sugerida',
                            'Sin evidencia' => 'd5-sin-evidencia',
                            default => 'd5-no-aplica',
                        };
                        ?>
                        <details class="d5-cell <?= escape_html($stateClass) ?>">
                            <summary>
                                <b><?= escape_html($level) ?></b>
                                <span><?= escape_html($cell['estado']) ?></span>
                                <small><?= count($cell['cargos']) ?> cargos &middot; <?= count($cell['afirmaciones']) ?> afirmaciones</small>
                            </summary>
                            <?php if ($cell['vacío']): ?>
                                <p><?= escape_html($cell['motivo']) ?></p>
                                <p><strong>Tarea:</strong> <?= escape_html($cell['tarea']) ?></p>
                            <?php endif; ?>
                            <?php foreach ($cell['cargos'] as $cargo): ?>
                                <p><code><?= escape_html($cargo['codigo']) ?></code> &middot; <?= escape_html($cargo['titulo']) ?><?= $cargo['simulado'] ? ' <b class="demo">SIMULADO</b>' : '' ?></p>
                            <?php endforeach; ?>
                            <?php foreach ($cell['afirmaciones'] as $claim): ?>
                                <p><code><?= escape_html($claim['codigo']) ?></code> <?= escape_html($claim['atributo']) ?>: <?= escape_html($claim['valor']) ?> &middot; <?= escape_html($claim['estado_evidencia']) ?> / <?= escape_html($claim['estado_vigencia']) ?><?= $claim['simulado'] ? ' &middot; SIMULADO' : '' ?></p>
                            <?php endforeach; ?>
                        </details>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <p><strong><?= count($audit['vacios']) ?> vacíos detectados</strong></p>
    <a class="button secondary" href="auditoria.php">Abrir Auditoría Día 5</a>
</section>
<section class="panel d5-agent" aria-labelledby="d5-agent-title">
    <div class="d5-agent-heading">
        <div>
            <span class="d5-agent-kicker">ESTRATEGA R01 · SOLO LECTURA</span>
            <h2 id="d5-agent-title">Conversa con el estratega</h2>
        </div>
        <button class="secondary" type="button" id="d5-agent-reset">Nuevo chat</button>
    </div>
    <p class="d5-agent-intro">Pregunta por la evidencia y los vacíos, o pide una propuesta de plan R01. El chat envía tu consulta y el contexto actual del expediente a Gemini. Sus respuestas requieren revisión humana y no cambian los registros.</p>
    <div class="d5-chat-log" id="d5-chat-log" role="log" aria-live="polite" aria-relevant="additions text" tabindex="0">
        <article class="d5-chat-message d5-chat-assistant">
            <strong>Estratega PREVERIX</strong>
            <p>Hola. Puedo ayudarte a revisar la matriz, explicar los vacíos o preparar una propuesta R01 con la evidencia disponible.</p>
        </article>
    </div>
    <form id="d5-chat-form" class="d5-chat-form">
        <?= csrf_field() ?>
        <label for="d5-chat-message">Tu consulta</label>
        <textarea id="d5-chat-message" name="message" rows="2" maxlength="1000" required placeholder="Ej.: Explica qué evidencia falta en Contratos a nivel Profesional."></textarea>
        <div class="d5-chat-controls">
            <span id="d5-chat-status" class="muted" role="status" aria-live="polite"></span>
            <button type="submit">Enviar mensaje</button>
        </div>
    </form>
</section>
<p class="muted">Si el estratega prepara un plan, podrás enviarlo a Auditoría Día 5 para validarlo antes de aceptarlo.</p>
<script src="assets/day5-chat.js" defer></script>
<?php render_footer(); ?>
