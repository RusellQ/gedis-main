# 010 · Plazo de concentración y decisión — Plan

**Ticket:** —

## Enfoque

La fecha límite vive en un servicio. La campana y la ficha individual usan esa misma fecha. Ampliar escribe `ampliacion_fecha_concentracion`. Histórico y baja reutilizan los endpoints que ya existen.

## Hallazgos de investigación

- `fecha_concentracion` ya se llena al pasar a concentración.
- `plazo_ac` está en `series`.
- `ampliacion_fecha_concentracion` ya fue creada en `gda.expedientes` con `DATE NULL`.
- La campana todavía lista por `fecha_cierre` a todo lo que no está en trámite.
- `Individual.vue` solo ofrece «Mandar a histórico» cuando el estado es concentración, y la baja solo en histórico.

## Archivos afectados

| Archivo | Tipo de cambio |
|---|---|
| `app/Services/CicloVitalConcentracionService.php` | nuevo |
| `app/Models/Expediente.php` | modificar — columna y cast |
| `app/Http/Controllers/ExpedienteController.php` | modificar — datos del aviso y ampliación |
| `app/Providers/AppServiceProvider.php` | modificar — campana por plazo de concentración |
| `routes/web.php` | modificar — ruta de ampliación |
| `resources/js/admin/Individual.vue` | modificar — tres opciones |
| `tests/Unit/CicloVitalConcentracionServiceTest.php` | nuevo |

## Implementación

1. Calcular la fecha límite: ampliación si existe; si no, fecha de ingreso más `plazo_ac`.
2. Avisar con la misma ventana de 6 meses del trámite. Vencido el día de la fecha o después.
3. Quitar de la campana el criterio de fecha de cierre, para que concentración no avise por esa fecha.
4. Exponer en el expediente si está por vencer o vencido, y la fecha límite.
5. `POST /expedientes/{id}/ampliar-concentracion` con los años a sumar.
6. En la ficha, mostrar las tres acciones cuando el aviso aplica.

## Decisiones

- **La ampliación es la nueva fecha de vencimiento** — no se guardan los años sueltos ni se altera la serie.
- **No hay paso automático** — histórico y baja los confirma una persona.
- **Sin migración** — la columna ya está en la base.

## Riesgos y consideraciones

- Un expediente en concentración sin `fecha_concentracion` o sin `plazo_ac` no entra al aviso.
- La baja desde concentración usa el mismo registro de `ExpedienteBaja` que la baja desde histórico.
