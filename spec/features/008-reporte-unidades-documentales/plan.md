# 008 · Unidades documentales en el reporte de expedientes — Plan

**Ticket:** —

## Enfoque

La pantalla de reportes y el PDF de inventario ya existen. Se agrega una marca, apagada por defecto, que pide incluir unidades documentales. Esas unidades ya están en MySQL (`unidades_documentales`) y el controlador ya las carga con el expediente. No hay migración ni nivel nuevo en la jerarquía: la unidad se muestra debajo del expediente al que pertenece.

## Hallazgos de investigación

- `resources/js/admin/Reportes.vue` arma los filtros y descarga el PDF con un formulario GET a `/reportes/pdf`.
- `ReporteController::filtrar` y `generarPDF` ya hacen `with('unidadesDocumentales')` y filtran por `id_dependencia`.
- `resources/views/pdf/expedientes.blade.php` imprime solo la fila del expediente. No usa la relación.
- `UnidadDocumental` guarda `tipo`, `nombre`, `descripcion` y `archivo`. El archivo queda fuera de este reporte.

## Archivos afectados

| Archivo | Tipo de cambio |
|---|---|
| `resources/js/admin/Reportes.vue` | modificar |
| `app/Http/Controllers/ReporteController.php` | modificar |
| `resources/views/pdf/expedientes.blade.php` | modificar |
| `tests/Feature/ReporteExpedientesUnidadesPdfTest.php` | nuevo |

## Implementación

1. En `Reportes.vue`, agregar la casilla «Incluir unidades documentales», apagada al entrar. Si está marcada, debajo de cada expediente de la tabla mostrar tipo, nombre y descripción. Al generar el PDF, enviar `incluir_unidades=1`.
2. En `ReporteController::generarPDF`, leer esa marca y pasarla a la vista. Ordenar las unidades por `id` en el listado y en el PDF.
3. En `pdf/expedientes.blade.php`, si la marca viene activa, insertar bajo cada expediente un bloque con tipo, nombre y descripción. Si no tiene unidades, indicarlo. No imprimir `archivo`.
4. Cubrir la vista del PDF con una prueba que distinga marca apagada, marca encendida y expediente sin unidades.

## Decisiones

- **Una casilla por expediente, en la tabla** — así se elige cuáles llevan unidades. Apagada por defecto, el PDF no las imprime hasta que se marquen.
- **Debajo del expediente** — la unidad no es otra fila del inventario; cuelga del expediente, en la tabla y en el PDF.
- **Solo tipo, nombre y descripción** — son los datos pedidos. El archivo adjunto no entra al reporte.
- **Misma consulta y mismo alcance por dependencia** — no se abre otro endpoint ni se toca el esquema.

## Riesgos

- **Tabla anidada en DomPDF** — el bloque de unidades va en una fila de ancho completo, con tabla propia y texto corto, para que el inventario horizontal no se rompa.
- **Expedientes sin unidades** — se conserva la fila del expediente y se escribe que no hay unidades, para que la marca no parezca ignorada.

## Impacto en datos / permisos

Ninguno en el esquema. No hay migración ni variables de entorno. Sigue aplicando el filtro por dependencia que ya tiene el reporte.
