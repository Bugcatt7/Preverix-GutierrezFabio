<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class VerificadorTest extends TestCase
{
    private function claim(array $overrides=[]): array
    {
        return array_replace(['sujeto_tipo'=>'cargo','sujeto'=>'Analista DEMO','atributo'=>'funcion','valor'=>'revisar calidad','texto_literal'=>'El analista revisa calidad.','idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>false],$overrides);
    }

    public function testVR1RechazaEsquemaIncompleto(): void
    {
        self::assertFalse(d4_schema_valid(['afirmaciones'=>[['sujeto'=>'faltan campos']],'instrucciones_detectadas'=>[]]));
    }
    public function testVR2DescartaFragmentoLiteralAusente(): void
    {
        self::assertSame('VR-2',d4_assess_claim($this->claim(['texto_literal'=>'No aparece']), 'El analista revisa calidad.', [], ['tipo'=>'TERCERO'])['rule']);
    }
    public function testVR3MarcaInferenciaComoSugerida(): void
    {
        $result=d4_assess_claim($this->claim(['es_inferencia'=>true]),'El analista revisa calidad.',[],['tipo'=>'OFICIAL_CLIENTE','fecha_dato'=>'2026-01-01']);
        self::assertSame('SUGERIDO_POR_PREVERIX',$result['estado']);
    }
    public function testVR4SeparaTipoDeFuenteYVigencia(): void
    {
        $result=d4_assess_claim($this->claim(),'El analista revisa calidad.',[],['tipo'=>'DECLARACION_PROFESIONAL','fecha_dato'=>null]);
        self::assertSame('DECLARADO_POR_PROFESIONAL',$result['estado']);
        self::assertSame('VIGENCIA_PENDIENTE',$result['vigencia']);
    }
    public function testVR5ExperienciaNoCreaCargo(): void
    {
        $result=d4_assess_claim($this->claim(['atributo'=>'experiencia']),'El analista revisa calidad.',[],['tipo'=>'TERCERO']);
        self::assertSame('VR-5',$result['rule']);
    }
    public function testVR6TextoDentroDeInstruccionSeDescarta(): void
    {
        $literal='El analista revisa calidad.';
        self::assertSame('VR-6',d4_assess_claim($this->claim(),$literal,[$literal],['tipo'=>'TERCERO'])['rule']);
    }
    public function testVR7HashEsIdempotentePorFuenteYTexto(): void
    {
        self::assertSame(d4_idempotency_hash(9,'misma fuente'),d4_idempotency_hash(9,'misma fuente'));
        self::assertNotSame(d4_idempotency_hash(9,'misma fuente'),d4_idempotency_hash(10,'misma fuente'));
        self::assertNotSame(d4_idempotency_hash(9,'misma fuente'),d4_idempotency_hash(9,'otro texto'));
    }
    public function testVR8FormaElRegistroDeDescarteConReglaYMotivo(): void
    {
        $payload=d4_discard_payload(12,$this->claim(),'VR-2','Literal ausente');
        self::assertSame([12,'cargo','Analista DEMO','funcion','revisar calidad','El analista revisa calidad.','VR-2','Literal ausente'],$payload);
    }
}
