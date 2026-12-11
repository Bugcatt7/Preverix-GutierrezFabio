<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class AuditorTest extends TestCase
{
    public function testCeldaSinEvidenciaEsVacio(): void
    {
        $result=d5_classify_cell(true,[]);
        self::assertSame('Sin evidencia',$result['estado']); self::assertTrue($result['vacio']);
    }
    public function testCeldaSoloSugeridaEsVacio(): void
    {
        $result=d5_classify_cell(true,[['estado_evidencia'=>'SUGERIDO_POR_PREVERIX','estado_vigencia'=>'VIGENCIA_PENDIENTE']]);
        self::assertSame('Solo sugerida',$result['estado']); self::assertTrue($result['vacio']);
    }
    public function testCeldaConEvidenciaVigenteNoEsVacio(): void
    {
        $result=d5_classify_cell(true,[['estado_evidencia'=>'CONFIRMADO_POR_CLIENTE','estado_vigencia'=>'VIGENTE_CON_EVIDENCIA']]);
        self::assertSame('Con evidencia del cliente',$result['estado']); self::assertFalse($result['vacio']);
    }
    public function testTodasCubiertasDevuelveAdvertenciaTextual(): void
    {
        $cells=[['vacío'=>false,'estado'=>'Con evidencia del cliente']];
        $result=d5_audit_result($cells);
        self::assertSame(D5_CLOSED_WARNING,$result['advertencia']); self::assertSame([],$result['vacios']);
    }
}
