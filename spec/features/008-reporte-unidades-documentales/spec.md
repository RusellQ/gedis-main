# 008 · Unidades documentales en el reporte de expedientes

**Estado:** implementado ✅
**Ticket:** —

## Qué hace

En la tabla de Reportes de expedientes, cada fila tiene una casilla para incluir las unidades de ese expediente. Un botón junto a la tabla marca o quita todos los resultados visibles. El inventario de expedientes sale en su PDF, sin unidades. Las unidades de los expedientes marcados salen en otro PDF, agrupadas por clave y nombre, con tipo, nombre y descripción. En la tabla, al marcar un expediente, sus unidades se ven debajo para revisarlas antes de imprimir.

## Por qué

El inventario de expedientes no dice qué documentos contiene cada uno. Quien arma el reporte necesita ver esas unidades en el mismo documento, y decidir en cada generación si se imprimen o no.

## Para quién

Personal archivístico y responsables de control archivístico que ya consultan y exportan el reporte de expedientes.

## Criterios de aceptación

- [x] El PDF del inventario no lista unidades documentales.
- [x] Si un expediente está marcado, la tabla lo muestra debajo con tipo, nombre y descripción, y el PDF de unidades lo agrupa con su clave y nombre. Los que no se marcan no entran a ese PDF.
- [x] El botón junto a la tabla marca las unidades de todos los resultados visibles, y las quita si ya estaban todas marcadas.
- [x] El botón «PDF de unidades» genera ese segundo documento solo con los expedientes marcados.
- [x] Un expediente marcado sin unidades sigue saliendo en el reporte e indica que no tiene unidades documentales.
- [x] El archivo PDF de la unidad no se imprime ni se muestra.
- [x] El reporte sigue limitado a la dependencia del usuario que lo genera.

## Fuera de alcance

- No se editan ni se dan de alta unidades desde Reportes.
- No se cambia el inventario de columnas del expediente ni otros PDF (vencidos, cuadro general, catálogos, carátula).
- No se imprime el archivo adjunto de la unidad.
