<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class PlanR01Test extends TestCase
{
    private function fixture(): array
    {
        $milestones=['registro de proveedor','categoría de proveedor','interlocutor','presentación','evaluación','solicitud de cotización'];
        $cells=[]; foreach(D5_FAMILIES as $family)foreach(D5_LEVELS as $level)$cells[]=['familia'=>$family,'nivel'=>$level,'afirmaciones'=>[]];
        $steps=[]; foreach($milestones as $i=>$milestone){$cell=$cells[$i];$steps[]=['paso'=>$i+1,'accion'=>'Verificar '.$milestone.' por canal oficial.','cargo_o_canal'=>'Canal oficial por verificar; celda: '.$cell['familia'].' | '.$cell['nivel'],'pertinencia'=>'alta','confianza'=>'Sin afirmación citada; requiere verificación','afirmaciones_citadas'=>[],'es_verificacion'=>true,'simulado'=>false];}
        return [['plan_r01'=>$steps,'vacios_que_limitan_el_plan'=>[],'advertencia'=>'El plan no garantiza una solicitud de cotización.'],['celdas'=>$cells]];
    }
    public function testPlanValidoEsAceptado(): void
    {
        [$plan,$audit]=$this->fixture(); self::assertTrue(d5_validate_plan($plan,$audit)[0]);
    }
    public function testPasoOperativoSinCitaEsRechazado(): void
    {
        [$plan,$audit]=$this->fixture(); $plan['plan_r01'][0]['es_verificacion']=false;
        self::assertFalse(d5_validate_plan($plan,$audit)[0]);
    }
    public function testPlanQueMezclaPertinenciaYConfianzaEsRechazado(): void
    {
        [$plan,$audit]=$this->fixture(); $plan['plan_r01'][0]['confianza']='alta; Sin afirmación citada; requiere verificación';
        self::assertFalse(d5_validate_plan($plan,$audit)[0]);
    }
}
