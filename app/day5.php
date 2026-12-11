<?php
declare(strict_types=1);

const D5_FAMILIES = ['Compras de bienes', 'Contratos', 'Materiales y almacenes'];
const D5_LEVELS = ['Gerencia', 'Jefatura / superintendencia', 'Profesional'];
const D5_CLOSED_WARNING = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

function d5_classify_cell(bool $applicable, array $claims): array
{
    $states=array_column($claims,'estado_evidencia');
    $validClient=false;
    foreach($claims as $claim) if(in_array($claim['estado_evidencia']??'', ['CONFIRMADO_POR_CLIENTE','CORROBORADO_INDEPENDIENTE'],true) && ($claim['estado_vigencia']??'')==='VIGENTE_CON_EVIDENCIA') $validClient=true;
    $supported=array_intersect($states,['DECLARADO_POR_PROFESIONAL','REPORTADO_POR_TERCERO']);
    $suggestedOnly=count($states)>0 && count(array_diff($states,['SUGERIDO_POR_PREVERIX','PENDIENTE_O_EN_CONFLICTO']))===0;
    if(!$applicable)return ['estado'=>'No aplica','motivo'=>'La matriz marca esta combinación como no aplicable.','vacio'=>false];
    if(!$claims)return ['estado'=>'Sin evidencia','motivo'=>'No hay afirmaciones actuales asociadas a cargos de esta familia y nivel.','vacio'=>true];
    if($validClient)return ['estado'=>'Con evidencia del cliente','motivo'=>'Hay al menos una afirmación confirmada por cliente o corroborada independientemente y vigente con evidencia.','vacio'=>false];
    if($suggestedOnly)return ['estado'=>'Solo sugerida','motivo'=>'Las afirmaciones actuales son sugeridas por PREVERIX o están pendientes/en conflicto.','vacio'=>true];
    if($supported)return ['estado'=>'Evidencia parcial','motivo'=>'Hay evidencia de terceros o declarada por profesional, pero ninguna afirmación cumple el criterio vigente confirmado/corroborado.','vacio'=>true];
    return ['estado'=>'Evidencia parcial','motivo'=>'Hay afirmaciones, pero ninguna cumple el criterio de evidencia confirmada/corroborada vigente.','vacio'=>true];
}

function d5_audit_result(array $cells, int $expedienteId=1): array
{
    $gaps=array_values(array_filter($cells,static fn($cell)=>!empty($cell['vacío'])));
    return ['expediente_id'=>$expedienteId,'celdas'=>$cells,'vacios'=>$gaps,'advertencia'=>count($gaps)?null:D5_CLOSED_WARNING];
}

function d5_audit(PDO $pdo, int $expedienteId = 1): array
{
    $cellQuery = $pdo->prepare('SELECT celda_id, familia, nivel, aplicable, prioridad FROM CELDA_MATRIZ WHERE expediente_id=?');
    $cellQuery->execute([$expedienteId]);
    $cells = [];
    foreach ($cellQuery->fetchAll() as $cell) {
        $query = $pdo->prepare("SELECT c.cargo_id,c.codigo,c.titulo_original,c.es_simulado,
                a.afirmacion_id,a.estado_evidencia,a.estado_vigencia,a.estado_version,a.atributo,a.valor,
                f.fuente_id,f.tipo AS tipo_fuente,f.referencia,f.es_simulada AS fuente_simulada
            FROM CARGO c LEFT JOIN AFIRMACION a ON a.sujeto_tipo='CARGO' AND a.sujeto_id=c.cargo_id AND a.estado_version='ACTUAL'
            LEFT JOIN FUENTE f ON f.fuente_id=a.fuente_id
            WHERE c.organizacion_id=(SELECT organizacion_id FROM EXPEDIENTE WHERE expediente_id=?)
              AND c.familia_funcional=? AND c.nivel=? ORDER BY c.codigo,a.afirmacion_id");
        $query->execute([$expedienteId, $cell['familia'], $cell['nivel']]);
        $rows = $query->fetchAll();
        $claims = array_values(array_filter($rows, static fn($r) => $r['afirmacion_id'] !== null));
        $classification=d5_classify_cell((bool)$cell['aplicable'],$claims); $status=$classification['estado']; $reason=$classification['motivo'];
        $cargoMap=[]; foreach ($rows as $r) if ($r['cargo_id'] !== null) $cargoMap[(int)$r['cargo_id']] = ['codigo'=>$r['codigo'],'titulo'=>$r['titulo_original'],'simulado'=>(bool)$r['es_simulado']];
        $gap = in_array($status, ['Sin evidencia','Solo sugerida','Evidencia parcial'], true);
        $cells[] = [
            'celda_id'=>(int)$cell['celda_id'],'familia'=>$cell['familia'],'nivel'=>$cell['nivel'],'prioridad'=>$cell['prioridad'],
            'aplicable'=>(bool)$cell['aplicable'],'estado'=>$status,'motivo'=>$reason,'vacío'=>$classification['vacio'],
            'cargos'=>array_values($cargoMap),'afirmaciones'=>array_map(static fn($r)=>[
                'codigo'=>'AFI-'.$r['afirmacion_id'],'cargo_codigo'=>$r['codigo'],'titulo'=>$r['titulo_original'],
                'atributo'=>$r['atributo'],'valor'=>$r['valor'],'estado_evidencia'=>$r['estado_evidencia'],
                'estado_vigencia'=>$r['estado_vigencia'],'fuente_id'=>(int)$r['fuente_id'],'fuente'=>$r['referencia'],
                'simulado'=>(bool)$r['es_simulado'] || (bool)$r['fuente_simulada'],
            ], $claims),
            'tarea'=>$gap ? d5_task($cell['familia'], $cell['nivel'], $status) : null,
        ];
    }
    return d5_audit_result($cells,$expedienteId);
}

function d5_task(string $family, string $level, string $status): string
{
    return 'Verificar en canales oficiales de MMG/Las Bambas qué cargos cumplen la función de ' . $family . ' a nivel ' . $level
        . '; contrastar organigrama, portal de proveedores y convocatorias públicas. Consultas D0: “' . $family . '” “' . $level
        . '” Las Bambas; site:mmg.com compras proveedores; site:lasbambas.com proveedores. Registrar fuente, fecha y afirmación; no asignar estado ni vigencia sin verificación.';
}

function d5_expedient(PDO $pdo, int $expedienteId = 1): array
{
    $q=$pdo->prepare('SELECT e.expediente_id,e.pais,e.oferta,e.ruta,e.objetivo,o.nombre_comercial,o.dominio_oficial FROM EXPEDIENTE e JOIN ORGANIZACION o ON o.organizacion_id=e.organizacion_id WHERE e.expediente_id=?');
    $q->execute([$expedienteId]); $case=$q->fetch();
    if (!$case) throw new RuntimeException('No existe el expediente solicitado.');
    $a=$pdo->prepare('SELECT accion_id,paso,canal,estado,celda_id,fuente_id,referencias_agente FROM ACCION WHERE expediente_id=? ORDER BY accion_id');
    $a->execute([$expedienteId]); $case['hitos']=$a->fetchAll();
    return $case;
}

function d5_validate_plan($data, array $audit): array
{
    if (!is_array($data) || array_diff(array_keys($data), ['plan_r01','vacios_que_limitan_el_plan','advertencia']) || !isset($data['plan_r01'],$data['vacios_que_limitan_el_plan'],$data['advertencia'])) return [false,'JSON debe incluir plan_r01, vacios_que_limitan_el_plan y advertencia, sin campos extra.'];
    if (!is_array($data['plan_r01']) || count($data['plan_r01']) < 5 || count($data['plan_r01']) > 8) return [false,'El plan debe contener entre 5 y 8 pasos.'];
    if (!is_array($data['vacios_que_limitan_el_plan']) || !is_string($data['advertencia']) || $data['advertencia'] !== 'El plan no garantiza una solicitud de cotización.') return [false,'Formato incorrecto; la advertencia requerida debe ser exacta.'];
    foreach($data['vacios_que_limitan_el_plan'] as $gap) if(!is_string($gap)||trim($gap)==='') return [false,'Cada vacío que limita el plan debe ser texto con celda y motivo.'];
    $known=[]; foreach ($audit['celdas'] as $c) foreach ($c['afirmaciones'] as $a) $known[$a['codigo']]=$a;
    $normalizedJson=mb_strtolower(json_encode($data['plan_r01'], JSON_UNESCAPED_UNICODE));
    $normalizedJson=strtr($normalizedJson,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u']);
    foreach (['registro','categoria','interlocutor','presentacion','evaluacion','cotizacion'] as $milestone) if (!str_contains($normalizedJson,$milestone)) return [false,'El plan debe cubrir todos los hitos R01; falta: '.$milestone.'.'];
    foreach ($data['plan_r01'] as $i=>$step) {
        $keys=['paso','accion','cargo_o_canal','pertinencia','confianza','afirmaciones_citadas','es_verificacion','simulado'];
        if (!is_array($step) || array_diff(array_keys($step),$keys) || array_diff($keys,array_keys($step))) return [false,'Paso '.($i+1).': estructura JSON incorrecta.'];
        if ((int)$step['paso'] !== $i+1 || !is_string($step['accion']) || !is_string($step['cargo_o_canal']) || !in_array($step['pertinencia'],['alta','media','baja'],true) || !is_string($step['confianza']) || !is_array($step['afirmaciones_citadas']) || !is_bool($step['es_verificacion']) || !is_bool($step['simulado'])) return [false,'Paso '.($i+1).': tipos o valores inválidos.'];
        foreach ($step['afirmaciones_citadas'] as $citation) {
            if (!is_string($citation) || !isset($known[$citation])) return [false,'Paso '.($i+1).': cita una afirmación inexistente.'];
            if (!str_contains($step['confianza'],$known[$citation]['estado_evidencia']) || !str_contains($step['confianza'],$known[$citation]['estado_vigencia'])) return [false,'Paso '.($i+1).': confianza debe expresar el estado de evidencia y la vigencia exactos de cada cita.'];
            if (!str_contains($step['cargo_o_canal'],$known[$citation]['cargo_codigo'])) return [false,'Paso '.($i+1).': vincula la cita con el código del cargo correspondiente.'];
            if ($known[$citation]['simulado'] && !$step['simulado']) return [false,'Paso '.($i+1).': debe conservar la etiqueta de dato simulado.'];
        }
        if (!$step['es_verificacion'] && !$step['afirmaciones_citadas']) return [false,'Paso '.($i+1).': toda acción que no sea verificación requiere cita.'];
        if (!$step['afirmaciones_citadas']) {
            $scope=$step['accion'].' '.$step['cargo_o_canal']; $hasCell=false;
            foreach($audit['celdas'] as $cell) if(mb_stripos($scope,$cell['familia'])!==false && mb_stripos($scope,$cell['nivel'])!==false){$hasCell=true;break;}
            if(!$hasCell) return [false,'Paso '.($i+1).': una verificación sin cita debe indicar la familia y el nivel de la celda que investiga.'];
        }
        $confidenceKey=mb_strtolower($step['confianza']); $confidenceKey=strtr($confidenceKey,["\u{00E1}"=>'a',"\u{00E9}"=>'e',"\u{00ED}"=>'i',"\u{00F3}"=>'o',"\u{00FA}"=>'u']);
        if (!$step['afirmaciones_citadas'] && $confidenceKey!=='sin afirmacion citada; requiere verificacion') return [false,'Paso '.($i+1).': sin citas, confianza debe ser exactamente “Sin afirmación citada; requiere verificación” y no mezclar pertinencia.'];
        if (preg_match('/\b(pertinencia|alta|media|baja)\b/u',$confidenceKey)) return [false,'Paso '.($i+1).': confianza no debe mezclar el campo de pertinencia.'];
    }
    return [true,'Plan válido. Revisión humana requerida antes de aceptarlo.'];
}
