<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

render_header('Estratega R01');
echo '<link rel="stylesheet" href="assets/day5.css">';
?>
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
