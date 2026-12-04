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
        $this->assertStringNotContainsString('Fondo:', $html);
    }

    public function test_el_inventario_muestra_filtros_elegidos_y_columnas_nuevas(): void
    {
        $expediente = $this->expediente([]);
        $expediente->no_legajos = 4;
        $expediente->ubicacion_topografica = 'Archivo de concentración, estante 2';
        $expediente->observacion = 'Caja en buen estado';
        $expediente->serie = (object) ['plazo_at' => 2, 'plazo_ac' => 3];

        $html = view('pdf.expedientes', [
            'expedientes' => collect([$expediente]),
            'estadoFiltro' => null,
            'fechaInicio' => null,
            'fechaFin' => null,
            'filtrosCatalogo' => [
                ['etiqueta' => 'Fondo', 'valor' => '01 — Gobierno'],
                ['etiqueta' => 'Serie', 'valor' => '1C — Correspondencia'],
            ],
        ])->render();

        $this->assertStringContainsString('Fondo:', $html);
        $this->assertStringContainsString('01 — Gobierno', $html);
        $this->assertStringContainsString('Serie:', $html);
        $this->assertStringContainsString('1C — Correspondencia', $html);
        $this->assertStringNotContainsString('Subfondo:', $html);
        $this->assertStringNotContainsString('Sección:', $html);
        $this->assertStringNotContainsString('Subserie:', $html);

        preg_match_all('/<tr>(.*?)<\/tr>/s', $html, $filas);
        $encabezado = $filas[1][0];
        $subencabezado = $filas[1][1];

        $this->assertLessThan(
            strpos($encabezado, 'CÓDIGO DE CLASIFICACIÓN ARCHIVÍSTICA'),
            strpos($encabezado, 'NÚMERO CONSECUTIVO')
        );
        $this->assertLessThan(
            strpos($encabezado, 'NÚMERO DE FOJAS'),
            strpos($encabezado, 'NO. DE LEGAJOS')
        );
        $this->assertLessThan(
            strpos($encabezado, 'UBICACIÓN DEL DOCUMENTO'),
            strpos($encabezado, 'VIGENCIA DOCUMENTAL')
        );
        $this->assertLessThan(
            strpos($encabezado, 'OBSERVACIONES'),
            strpos($encabezado, 'UBICACIÓN DEL DOCUMENTO')
        );
        $this->assertLessThan(strpos($subencabezado, '>AC<'), strpos($subencabezado, '>AT<'));
        $this->assertLessThan(strpos($subencabezado, 'TOTAL DE AÑOS'), strpos($subencabezado, '>AC<'));

        $this->assertStringContainsString('>1<', $html);
        $this->assertStringContainsString('>4<', $html);
        $this->assertStringContainsString('>2<', $html);
        $this->assertStringContainsString('>3<', $html);
        $this->assertStringContainsString('>5<', $html);
        $this->assertStringContainsString('Archivo de concentración, estante 2', $html);
        $this->assertStringContainsString('Caja en buen estado', $html);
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
