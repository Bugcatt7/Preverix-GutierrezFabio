<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/day5.php';
$pdo=database(); $pdo->beginTransaction();
try {
    $before=d5_audit($pdo);
    $case=d5_expedient($pdo);
    if(count($before['celdas'])!==9 || count($case['hitos'])<6 || count(array_filter($case['hitos'],static fn($h)=>$h['celda_id']!==null))<6) throw new RuntimeException('La matriz 3x3 o los hitos R01 trazados no están completos.');
    $sample=$pdo->query('SELECT fuente_id FROM FUENTE ORDER BY fuente_id LIMIT 1')->fetchColumn();
    if(!$sample) throw new RuntimeException('Se necesita al menos una FUENTE para la prueba transaccional.');
    $insert=$pdo->prepare("INSERT INTO AFIRMACION (sujeto_tipo,sujeto_id,atributo,valor,fuente_id,estado_evidencia,estado_vigencia) VALUES ('CARGO',?,'d5_test_temporal','DEMO prueba temporal con rollback',?,'CONFIRMADO_POR_CLIENTE','VIGENTE_CON_EVIDENCIA')");
    foreach($before['vacios'] as $cell){
        $cargo=$pdo->prepare('SELECT c.cargo_id FROM CARGO c JOIN EXPEDIENTE e ON e.organizacion_id=c.organizacion_id WHERE e.expediente_id=? AND c.familia_funcional=? AND c.nivel=? ORDER BY c.cargo_id LIMIT 1');
        $cargo->execute([$before['expediente_id'],$cell['familia'],$cell['nivel']]); $cargoId=$cargo->fetchColumn();
        if(!$cargoId) throw new RuntimeException('No hay cargo demostrativo en '.$cell['familia'].' / '.$cell['nivel']);
        $insert->execute([(int)$cargoId,(int)$sample]);
    }
    $after=d5_audit($pdo);
    if(count($after['vacios'])!==0 || $after['advertencia']!==D5_CLOSED_WARNING) throw new RuntimeException('La auditoría no produjo el cierre esperado para el escenario simulado.');
    $labels=['registro de proveedor','categoría de proveedor','interlocutor','presentación','evaluación','solicitud de cotización']; $plan=[];
    foreach($labels as $i=>$label){$target=$before['vacios'][$i%count($before['vacios'])];$plan[]=['paso'=>$i+1,'accion'=>'Verificar '.$label.' por canal oficial.','cargo_o_canal'=>'Canal oficial por verificar; celda: '.$target['familia'].' | '.$target['nivel'],'pertinencia'=>'media','confianza'=>'Sin afirmación citada; requiere verificación','afirmaciones_citadas'=>[],'es_verificacion'=>true,'simulado'=>false];}
    $candidate=['plan_r01'=>$plan,'vacios_que_limitan_el_plan'=>[],'advertencia'=>'El plan no garantiza una solicitud de cotización.'];
    [$planOk]=d5_validate_plan($candidate,$before);
    if(!$planOk) throw new RuntimeException('El validador rechazó el fixture de verificación sin afirmaciones.');
    $claim=null; foreach($before['celdas'] as $cell) if($cell['afirmaciones']){$claim=$cell['afirmaciones'][0];break;}
    if(!$claim) throw new RuntimeException('Se necesita una AFI para probar la validación de citas.');
    $candidate['plan_r01'][0]['afirmaciones_citadas']=[$claim['codigo']];
    $candidate['plan_r01'][0]['cargo_o_canal']=$claim['cargo_codigo'];
    $candidate['plan_r01'][0]['simulado']=$claim['simulado'];
    $candidate['plan_r01'][0]['confianza']=$claim['estado_evidencia'].'; '.$claim['estado_vigencia'];
    $candidate['plan_r01'][0]['es_verificacion']=false;
    [$citedPlanOk]=d5_validate_plan($candidate,$before);
    if(!$citedPlanOk) throw new RuntimeException('El validador rechazó una cita AFI y sus estados correctos.');
    $candidate['plan_r01'][0]['afirmaciones_citadas']=['AFI-999999'];
    [$badPlanOk]=d5_validate_plan($candidate,$before);
    if($badPlanOk) throw new RuntimeException('El validador aceptó una cita AFI inexistente.');
    echo 'A1: '.count($before['celdas']).' celdas; '.count($before['vacios']).' vacíos antes de simular.'.PHP_EOL;
    echo 'A1/A5: '.count(array_filter($case['hitos'],static fn($h)=>$h['celda_id']!==null)).' acciones (hitos y plan aceptado) enlazadas a celdas.'.PHP_EOL;
    echo 'A2: se agregó una afirmación DEMO vigente confirmada por celda vacía dentro de la transacción; vacíos después: '.count($after['vacios']).PHP_EOL;
    echo 'A2: '.$after['advertencia'].PHP_EOL;
    echo 'A5: JSON de seis hitos de verificación válido aceptado; cita inexistente rechazada.'.PHP_EOL;
    echo 'Los cambios de prueba se revierten; no queda evidencia de prueba en la base.'.PHP_EOL;
} finally { if($pdo->inTransaction()) $pdo->rollBack(); }
