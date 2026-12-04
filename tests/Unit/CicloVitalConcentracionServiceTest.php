<?php

namespace Tests\Unit;

use App\Models\Expediente;
use App\Models\Serie;
use App\Services\CicloVitalConcentracionService;
use Carbon\Carbon;
use Tests\TestCase;

class CicloVitalConcentracionServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_el_plazo_ac_se_suma_a_la_fecha_de_ingreso(): void
    {
        $expediente = $this->enConcentracion('2004-01-01', 3);

        $this->assertSame('2007-01-01', CicloVitalConcentracionService::fechaLimiteConcentracion($expediente)->toDateString());
    }

    public function test_la_ampliacion_sustituye_el_vencimiento(): void
    {
        $expediente = $this->enConcentracion('2004-01-01', 3);
        $expediente->ampliacion_fecha_concentracion = '2009-01-01';

        $this->assertSame('2009-01-01', CicloVitalConcentracionService::fechaLimiteConcentracion($expediente)->toDateString());
    }

    public function test_ampliar_dos_anios_suma_al_vencimiento_vigente(): void
    {
        $expediente = $this->enConcentracion('2004-01-01', 3);

        $this->assertSame('2009-01-01', CicloVitalConcentracionService::fechaAmpliada($expediente, 2)->toDateString());

        $expediente->ampliacion_fecha_concentracion = '2009-01-01';

        $this->assertSame('2011-01-01', CicloVitalConcentracionService::fechaAmpliada($expediente, 2)->toDateString());
    }

    public function test_avisa_dentro_de_seis_meses_y_marca_vencido_el_dia_del_plazo(): void
    {
        $expediente = $this->enConcentracion('2004-01-01', 3);

        Carbon::setTestNow('2006-07-01');
        $this->assertTrue(CicloVitalConcentracionService::estaPorVencer($expediente));
        $this->assertFalse(CicloVitalConcentracionService::plazoCumplido($expediente));

        Carbon::setTestNow('2007-01-01');
        $this->assertFalse(CicloVitalConcentracionService::estaPorVencer($expediente));
        $this->assertTrue(CicloVitalConcentracionService::plazoCumplido($expediente));
    }

    public function test_sin_fecha_o_sin_plazo_no_hay_vencimiento(): void
    {
        $sinFecha = $this->enConcentracion(null, 3);
        $sinPlazo = $this->enConcentracion('2004-01-01', null);

        $this->assertNull(CicloVitalConcentracionService::fechaLimiteConcentracion($sinFecha));
        $this->assertNull(CicloVitalConcentracionService::fechaLimiteConcentracion($sinPlazo));
        $this->assertNull(CicloVitalConcentracionService::fechaAmpliada($sinPlazo, 2));
    }

    private function enConcentracion(?string $fechaIngreso, mixed $plazoAc): Expediente
    {
        $expediente = new Expediente([
            'estado' => 'en_concentracion',
            'fecha_concentracion' => $fechaIngreso,
        ]);
        $expediente->setRelation('serie', new Serie(['plazo_ac' => $plazoAc]));

        return $expediente;
    }
}
