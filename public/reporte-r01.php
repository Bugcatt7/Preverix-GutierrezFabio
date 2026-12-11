<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/day5.php';
$pdo=database(); $audit=d5_audit($pdo); $case=d5_expedient($pdo);
render_header('Reporte R01');
echo '<link rel="stylesheet" href="assets/day5-report.css"><section class="d5-compact d5-report">';
echo '<div class="report-head"><div><h2>'.escape_html($case['nombre_comercial']).' &middot; R01</h2><p>'.escape_html($case['pais']).' &middot; '.escape_html($case['oferta']).'</p></div><span class="report-badge">DEMO &middot; DATOS SIMULADOS</span></div>';
echo '<p><strong>Objetivo:</strong> '.escape_html($case['objetivo']).'</p><h2>Matriz familia &times; nivel</h2><table class="d5-report-matrix"><thead><tr><th>Familia</th>';
foreach(D5_LEVELS as $level) echo '<th>'.($level==='Jefatura / superintendencia'?'Jefatura /<br>superintendencia':escape_html($level)).'</th>';
echo '</tr></thead><tbody>';
foreach(D5_FAMILIES as $family){$familyLabel=$family==='Compras de bienes'?'Compras<br>de bienes':($family==='Materiales y almacenes'?'Materiales y<br>almacenes':escape_html($family));echo '<tr><th>'.$familyLabel.'</th>';foreach(D5_LEVELS as $level){$cell=null;foreach($audit['celdas'] as $candidate)if($candidate['familia']===$family&&$candidate['nivel']===$level){$cell=$candidate;break;}if(!$cell){echo '<td>-</td>';continue;}$citations=implode(', ',array_column($cell['afirmaciones'],'codigo'));$demo=($cell['cargos']||$cell['afirmaciones'])?' &middot; DEMO':'';echo '<td><strong>'.escape_html($cell['estado']).'</strong><br>'.count($cell['cargos']).' cargos / '.count($cell['afirmaciones']).' afirm.<br><small>'.escape_html($citations?:'Sin AFI').$demo.'</small></td>';}echo '</tr>';}
echo '</tbody></table><h2>Vacíos detectados &middot; '.count($audit['vacios']).'</h2>';
if(!$audit['vacios'])echo '<p class="report-warning">'.escape_html(D5_CLOSED_WARNING).'</p>';
else{echo '<ul class="d5-gap-list">';foreach($audit['vacios'] as $gap)echo '<li><strong>'.escape_html($gap['familia']).' / '.escape_html($gap['nivel']).' ('.$gap['prioridad'].'):</strong> '.escape_html($gap['estado']).'. Verificar cargos y canal oficial. Consulta D0: &quot;'.escape_html($gap['familia']).'&quot; &quot;'.escape_html($gap['nivel']).'&quot; Las Bambas.</li>';echo '</ul>';}
$accepted=[];
foreach($case['hitos'] as $action){$meta=json_decode((string)($action['referencias_agente']??''),true);if(is_array($meta)&&($meta['_origen']??'')==='estratega_r01'){$action['_meta']=$meta;$accepted[]=$action;}}
echo '<h2>'.($accepted?'Plan R01 aceptado por Fabio':'Plan R01 &middot; pendiente de revision').'</h2>';
if(!$accepted)echo '<p>Sin plan R01 aceptado; este informe es preliminar. Valida y acepta un JSON en Auditoria Dia 5 para incluir sus pasos.</p>';
else{echo '<ol class="d5-plan">';foreach($accepted as $index=>$step){$meta=$step['_meta'];$citations=$meta['afirmaciones_citadas']??[];echo '<li><strong>Paso '.escape_html($index+1).':</strong> '.escape_html($step['paso']).'<br><small>Canal/celda: '.escape_html($step['canal']??'').'; pertinencia: '.escape_html($meta['pertinencia']??'').'; confianza: '.escape_html($meta['confianza']??'').'; citas: '.escape_html($citations?implode(', ',$citations):'ninguna; paso de verificacion').'; verificacion: '.(!empty($meta['es_verificacion'])?'si':'no').'; simulado: '.(!empty($meta['simulado'])?'si':'no').'; estado: '.escape_html($step['estado']).'</small></li>';}echo '</ol>';}
echo '<p class="report-warning">El plan no garantiza una solicitud de cotizacion. Requiere revision humana y canales oficiales.</p><p class="no-print"><button onclick="window.print()">Imprimir / Guardar como PDF</button> <a href="auditoria.php">Volver a auditoria</a></p></section>';
render_footer();
