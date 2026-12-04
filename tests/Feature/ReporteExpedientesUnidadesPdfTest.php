<?php

namespace Tests\Feature;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use stdClass;
use Tests\TestCase;

class ReporteExpedientesUnidadesPdfTest extends TestCase
{
    public function test_el_inventario_no_incluye_unidades_documentales(): void
    {
        $html = view('pdf.expedientes', [
            'expedientes' => collect([$this->expediente([
                $this->unidad('Oficio', 'Solicitud de acceso', 'Descripción del oficio', 'documentos/secreto.pdf'),
            ])]),
            'estadoFiltro' => null,
            'fechaInicio' => null,
            'fechaFin' => null,
        ])->render();

        $this->assertStringContainsString('Expediente de prueba', $html);
        $this->assertStringNotContainsString('Unidades documentales', $html);
        $this->assertStringNotContainsString('Solicitud de acceso', $html);
        $this->assertStringNotContainsString('documentos/secreto.pdf', $html);
    }

    public function test_pdf_de_unidades_agrupa_tipo_nombre_y_descripcion(): void
    {
        $html = $this->renderUnidades([
            $this->unidad('Oficio', 'Solicitud de acceso', 'Descripción del oficio', 'documentos/secreto.pdf'),
        ]);

        $this->assertStringContainsString('UNIDADES DOCUMENTALES', $html);
        $this->assertStringContainsString('1C.01 — Expediente de prueba', $html);
        $this->assertStringContainsString('Oficio', $html);
        $this->assertStringContainsString('Solicitud de acceso', $html);
        $this->assertStringContainsString('Descripción del oficio', $html);
        $this->assertStringNotContainsString('documentos/secreto.pdf', $html);
    }

    public function test_pdf_de_unidades_conserva_el_expediente_sin_unidades(): void
    {
        $html = $this->renderUnidades([]);

        $this->assertStringContainsString('1C.01 — Expediente de prueba', $html);
        $this->assertStringContainsString('Sin unidades documentales', $html);
    }

    public function test_pdf_de_unidades_se_puede_renderizar(): void
    {
        $html = $this->renderUnidades([
            $this->unidad('Oficio', 'Solicitud de acceso', 'Descripción del oficio', 'documentos/secreto.pdf'),
        ]);

        $pdf = Pdf::loadHTML($html)->setPaper('letter', 'portrait')->output();

        $this->assertNotEmpty($pdf);
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_pdf_de_unidades_vacio_indica_que_no_hay_expedientes_marcados(): void
    {
        $html = view('pdf.unidades_documentales', [
            'expedientes' => collect(),
            'estadoFiltro' => null,
            'fechaInicio' => null,
            'fechaFin' => null,
        ])->render();

        $this->assertStringContainsString('No hay expedientes marcados para este reporte.', $html);
    }

    private function renderUnidades(array $unidades): string
    {
        return view('pdf.unidades_documentales', [
            'expedientes' => collect([$this->expediente($unidades)]),
            'estadoFiltro' => null,
            'fechaInicio' => null,
            'fechaFin' => null,
        ])->render();
    }

    private function expediente(array $unidades): stdClass
    {
        $expediente = new stdClass();
        $expediente->clave = '1C.01';
        $expediente->id = 10;
        $expediente->nombre = 'Expediente de prueba';
        $expediente->observacion = 'Asunto de prueba';
        $expediente->fecha_apertura = null;
        $expediente->fecha_cierre = null;
        $expediente->no_hojas = 3;
        $expediente->tradicion_documental = null;
        $expediente->soporte_documental = null;
        $expediente->caracter = null;
        $expediente->vigencia = null;
        $expediente->tiempo_conservacion = null;
        $expediente->unidadesDocumentales = new Collection($unidades);

        return $expediente;
    }

    private function unidad(string $tipo, string $nombre, ?string $descripcion, string $archivo): stdClass
    {
        $unidad = new stdClass();
        $unidad->tipo = $tipo;
        $unidad->nombre = $nombre;
        $unidad->descripcion = $descripcion;
        $unidad->archivo = $archivo;

        return $unidad;
    }
}
