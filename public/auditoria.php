<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/day5.php';
$audit=d5_audit(database());
$message=''; $planText=''; $valid=false; $plan=null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        verify_csrf_token(); $planText=post_text('plan_json','JSON del estratega',true,30000);
        $plan=json_decode($planText,true,32,JSON_THROW_ON_ERROR); [$valid,$message]=d5_validate_plan($plan,$audit);
        if ($valid && isset($_POST['aceptar'])) {
            $pdo=database(); $pdo->beginTransaction();
            try {
                foreach ($plan['plan_r01'] as $step) {
                    $sourceId=null; $cellId=null; $cargoId=null;
                    if ($step['afirmaciones_citadas']) {
                        $id=(int)substr($step['afirmaciones_citadas'][0],4);
                        $lookup=$pdo->prepare('SELECT fuente_id,sujeto_id FROM AFIRMACION WHERE afirmacion_id=? AND estado_version=\'ACTUAL\''); $lookup->execute([$id]);
                        if ($reference=$lookup->fetch()) { $sourceId=(int)$reference['fuente_id']; $cargoId=$reference['sujeto_id'] ? (int)$reference['sujeto_id'] : null; }
                    }
                    if (!$sourceId) {
                        foreach ($audit['celdas'] as $target) if (mb_stripos($step['accion'].' '.$step['cargo_o_canal'],$target['familia'])!==false && mb_stripos($step['accion'].' '.$step['cargo_o_canal'],$target['nivel'])!==false) { $cellId=$target['celda_id']; break; }
                    }
                    if (!$sourceId && !$cellId) throw new RuntimeException('No se pudo enlazar un paso a su fuente o celda de matriz.');
                    $agentMetadata=json_encode([
                        '_origen'=>'estratega_r01',
                        'afirmaciones_citadas'=>$step['afirmaciones_citadas'],
                        'pertinencia'=>$step['pertinencia'],
                        'confianza'=>$step['confianza'],
                        'es_verificacion'=>$step['es_verificacion'],
                        'simulado'=>$step['simulado'],
                    ],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                    $insert=$pdo->prepare('INSERT INTO ACCION (expediente_id,cargo_id,paso,canal,estado,fuente_id,celda_id,referencias_agente) VALUES (1,?,?,?,\'PENDIENTE\',?,?,?)');
                    $insert->execute([$cargoId,mb_substr($step['accion'],0,255),mb_substr($step['cargo_o_canal'],0,255),$sourceId,$cellId,$agentMetadata]);
                }
                $pdo->commit(); $message='Plan aceptado por ti y registrado como acciones pendientes. Las afirmaciones mantienen su estado original.'; $valid=false; $planText='';
            } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
        }
    } catch(Throwable $e) { $message='No se pudo procesar el JSON: '.$e->getMessage(); }
}
render_header('Auditoría y estratega · Día 5'); echo '<link rel="stylesheet" href="assets/day5.css">';
echo '<p>Auditoría determinista sobre afirmaciones actuales. Las propuestas del agente requieren revisión y aceptación humana.</p>';
echo '<div class="notice"><strong>Demostración:</strong> los datos DEMO son simulados y no son hallazgos sobre Las Bambas.</div>';
echo '<div class="actions"><a class="button" href="reporte-r01.php">Ver reporte imprimible</a> <a class="button secondary" href="api/auditoria.php">JSON de auditoría (n8n)</a></div>';
echo '<h2>Matriz familia × nivel</h2><div class="d5-map">';
foreach (D5_FAMILIES as $family) { echo '<section class="d5-row"><h3>'.escape_html($family).'</h3><div class="d5-cells">'; foreach(D5_LEVELS as $level) {
    $cell=null; foreach($audit['celdas'] as $candidate) if($candidate['familia']===$family && $candidate['nivel']===$level){$cell=$candidate;break;}
    if(!$cell)continue; $class='d5-'.strtolower(str_replace(' ','-',str_replace('í','i',$cell['estado'])));
    echo '<details class="d5-cell '.escape_html($class).'"><summary><b>'.escape_html($level).'</b><span>'.escape_html($cell['estado']).'</span><small>'.count($cell['cargos']).' cargos · '.count($cell['afirmaciones']).' afirmaciones</small></summary>';
    if($cell['vacío']) echo '<p>'.escape_html($cell['motivo']).'</p><p><strong>Tarea:</strong> '.escape_html($cell['tarea']).'</p>';
    foreach($cell['cargos'] as $cargo) echo '<p>'.escape_html($cargo['codigo']).' · '.escape_html($cargo['titulo']).($cargo['simulado']?' <b class="demo">SIMULADO</b>':'').'</p>';
    foreach($cell['afirmaciones'] as $claim) echo '<p><code>'.escape_html($claim['codigo']).'</code> '.escape_html($claim['atributo']).': '.escape_html($claim['valor']).' · '.escape_html($claim['estado_evidencia']).' / '.escape_html($claim['estado_vigencia']).($claim['simulado']?' · SIMULADO':'').'</p>';
    echo '</details>';
} echo '</div></section>'; } echo '</div>';
echo '<p><strong>'.count($audit['vacios']).' vacíos detectados</strong></p>';
if($audit['advertencia']) echo '<p class="notice">'.escape_html($audit['advertencia']).'</p>';
echo '<section class="panel d5-agent" aria-labelledby="d5-agent-title">';
echo '<div class="d5-agent-heading"><div><span class="d5-agent-kicker">ESTRATEGA R01 · SOLO LECTURA</span><h2 id="d5-agent-title">Conversa con el estratega</h2></div><button class="secondary" type="button" id="d5-agent-reset">Nuevo chat</button></div>';
echo '<p class="d5-agent-intro">Pregunta por la evidencia y los vacíos, o pide una propuesta de plan R01. El chat envía tu consulta y el contexto actual del expediente a Gemini. Sus respuestas requieren revisión humana y no cambian los registros.</p>';
echo '<div class="d5-chat-log" id="d5-chat-log" role="log" aria-live="polite" aria-relevant="additions text" tabindex="0"><article class="d5-chat-message d5-chat-assistant"><strong>Estratega PREVERIX</strong><p>Hola. Puedo ayudarte a revisar la matriz, explicar los vacíos o preparar una propuesta R01 con la evidencia disponible.</p></article></div>';
echo '<form id="d5-chat-form" class="d5-chat-form">'.csrf_field().'<label for="d5-chat-message">Tu consulta</label><textarea id="d5-chat-message" name="message" rows="2" maxlength="1000" required placeholder="Ej.: Explica qué evidencia falta en Contratos a nivel Profesional."></textarea><div class="d5-chat-controls"><span id="d5-chat-status" class="muted" role="status" aria-live="polite"></span><button type="submit">Enviar mensaje</button></div></form>';
echo '</section>';
echo '<h2 id="d5-plan-validator">Validar y aceptar el plan R01</h2><p>Tambi&#xE9;n puedes pegar aqu&#xED; un JSON preparado fuera del chat. La validaci&#xF3;n comprueba estructura, hitos, citas y trazabilidad; aceptar registra acciones pendientes sin cambiar los estados de evidencia.</p>';
if($message) echo '<p class="notice">'.escape_html($message).'</p>';
echo '<form method="post">'.csrf_field().'<label for="plan_json">JSON de salida R01</label><textarea id="plan_json" name="plan_json" rows="18" maxlength="30000" required>'.escape_html($planText).'</textarea><div class="actions"><button name="validar" value="1">Validar JSON</button>';
if($valid) echo '<button name="aceptar" value="1">Aceptar y guardar acciones</button><span>'.escape_html($message).'</span>';
echo '</div></form>';
echo '<script src="assets/day5-chat.js" defer></script>';
render_footer();
