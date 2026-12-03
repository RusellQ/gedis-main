<?php

namespace Tests\Unit;

use App\Models\Expediente;
use App\Models\Serie;
use App\Services\CicloVitalTramiteService;
use Carbon\Carbon;
use Tests\TestCase;

class CicloVitalTramiteServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tres_anios_desde_marzo_de_2025_cierran_el_mismo_dia_de_2028(): void
    {
        $limite = CicloVitalTramiteService::fechaLimiteTramite('2025-03-15', 3);

        $this->assertSame('2028-03-15', $limite->toDateString());
    }

    public function test_el_anio_de_creacion_no_alarga_el_plazo(): void
    {
        $limite = CicloVitalTramiteService::fechaLimiteTramite('2020-06-04', 3);

        $this->assertSame('2023-06-04', $limite->toDateString());
    }

    public function test_sin_fecha_o_sin_plazo_no_hay_cierre(): void
    {
        $this->assertNull(CicloVitalTramiteService::fechaLimiteTramite(null, 3));
        $this->assertNull(CicloVitalTramiteService::fechaLimiteTramite('2020-01-01', null));
    }

    public function test_el_dia_del_cierre_el_plazo_ya_esta_cumplido(): void
    {
        Carbon::setTestNow('2023-06-04');
        $expediente = $this->expedienteEnTramite('2020-06-04', 3);

        $this->assertTrue(CicloVitalTramiteService::plazoCumplido($expediente));
        $this->assertFalse(CicloVitalTramiteService::estaPorVencer($expediente));
    }

    public function test_el_dia_anterior_al_cierre_sigue_en_aviso(): void
    {
        Carbon::setTestNow('2023-06-03');
        $expediente = $this->expedienteEnTramite('2020-06-04', 3);

        $this->assertFalse(CicloVitalTramiteService::plazoCumplido($expediente));
        $this->assertTrue(CicloVitalTramiteService::estaPorVencer($expediente));
    }

    public function test_fuera_de_los_seis_meses_no_avisa(): void
    {
        Carbon::setTestNow('2022-12-03');
        $expediente = $this->expedienteEnTramite('2020-06-04', 3);

        $this->assertFalse(CicloVitalTramiteService::estaPorVencer($expediente));
    }

    public function test_anota_la_fecha_de_hoy_al_entrar_a_concentracion_y_no_la_pisa(): void
    {
        Carbon::setTestNow('2026-12-03');
        $expediente = $this->expedienteEnTramite('2026-06-17', 3);
        $expediente->estado = 'en_concentracion';

        $this->assertTrue(CicloVitalTramiteService::asignarFechaConcentracionSiFalta($expediente));
        $this->assertSame('2026-12-03', $expediente->fecha_concentracion->toDateString());
        $this->assertFalse(CicloVitalTramiteService::asignarFechaConcentracionSiFalta($expediente));
    }

    public function test_quien_ya_estaba_en_concentracion_usa_el_cierre_de_tramite_si_ya_paso(): void
    {
        Carbon::setTestNow('2026-12-03');
        $vencido = $this->expedienteEnTramite('2020-06-04', 3);
        $anticipado = $this->expedienteEnTramite('2026-06-17', 3);

        $this->assertSame('2023-06-04', CicloVitalTramiteService::fechaIngresoYaEnConcentracion($vencido));
        $this->assertSame('2026-12-03', CicloVitalTramiteService::fechaIngresoYaEnConcentracion($anticipado));
    }

    public function test_no_promueve_si_no_esta_en_tramite_o_no_hay_plazo(): void
    {
        Carbon::setTestNow('2026-12-03');

        $enConcentracion = $this->expedienteEnTramite('2020-06-04', 3);
        $enConcentracion->estado = 'en_concentracion';

        $sinPlazo = $this->expedienteEnTramite('2020-06-04', null);

        $this->assertFalse(CicloVitalTramiteService::plazoCumplido($enConcentracion));
        $this->assertFalse(CicloVitalTramiteService::plazoCumplido($sinPlazo));
    }

    private function expedienteEnTramite(string $fechaCreacion, mixed $plazoAt): Expediente
    {
        $expediente = new Expediente([
            'estado' => 'en_tramite',
            'fecha_creacion' => $fechaCreacion,
        ]);
        $expediente->setRelation('serie', new Serie(['plazo_at' => $plazoAt]));

        return $expediente;
    }
}
