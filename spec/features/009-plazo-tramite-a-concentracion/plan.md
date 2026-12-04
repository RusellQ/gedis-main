# 009 · Plazo de trámite y paso a concentración — Plan

**Ticket:** —

## Enfoque

La regla vive en un servicio de dominio. La fecha límite es la fecha de creación del expediente más `plazo_at` años de su serie, conservando día y mes. La campana y el cambio de estado usan esa misma fecha. No hay migración: `plazo_at` ya está en `series` y `fecha_creacion` en `expedientes`.

## Hallazgos de investigación

- La campana se arma en `AppServiceProvider` solo con `fecha_cierre` (vencido si ya pasó; por vencer si cae en los próximos 6 meses), sin mirar el estado ni `plazo_at`.
- El paso a concentración es manual en `ExpedienteController@cambiarEstado`, disparado desde `Individual.vue`.
- `Kernel::schedule` no tiene tareas de dominio.
- El alta pasa por `POST /guardarexpediente` y la edición por `PUT /editarexpedientes/{id}`.

## Archivos afectados

| Archivo | Tipo de cambio |
|---|---|
| `app/Services/CicloVitalTramiteService.php` | nuevo |
| `app/Console/Commands/PromoverTramiteVencido.php` | nuevo |
| `app/Console/Kernel.php` | modificar — programar el comando cada día |
| `app/Providers/AppServiceProvider.php` | modificar — promover y avisar con la fecha límite |
| `app/Http/Controllers/ExpedienteController.php` | modificar — al crear, editar y cambiar estado |
| `resources/views/layouts/master.blade.php` | modificar — texto del aviso de trámite |
| `resources/js/admin/Fondos.vue` | modificar — mostrar el mensaje del servidor |
| `resources/js/admin/Series.vue` | modificar — avisar si se guardó en concentración |
| `resources/js/admin/Correspondencia.vue` | modificar — mostrar el mensaje del servidor |
| `resources/js/admin/Expedientes.vue` | modificar — mostrar el mensaje del servidor |
| `resources/js/admin/Tramite.vue` | modificar — mostrar el mensaje del servidor |
| `resources/js/admin/Concentracion.vue` | modificar — mostrar el mensaje del servidor |
| `resources/js/admin/Historico.vue` | modificar — mostrar el mensaje del servidor |
| `tests/Unit/CicloVitalTramiteServiceTest.php` | nuevo |

## Implementación

1. Calcular la fecha límite y las dos preguntas (¿ya se cumplió?, ¿está dentro de los 6 meses?) en `CicloVitalTramiteService`.
2. Pasar a `en_concentracion` los que están en trámite y ya cumplieron el plazo. El servicio lo hace por expediente y por dependencia/departamento.
3. Llamar esa promoción al crear, al editar y al forzar el estado a trámite; responder con un mensaje en español cuando el guardado termina en concentración.
4. En la campana, excluir `en_tramite` de la comparación vieja por fecha de cierre, promover los vencidos del departamento y agregar los que vencen en 6 meses con el texto de la fecha límite.
5. Programar `expedientes:promover-tramite` todos los días para cubrir expedientes aunque nadie abra el sistema.
6. Cubrir con pruebas de unidad las fechas de los ejemplos (2020 y 2025) y los cortes de aviso y de cumplimiento.

## Decisiones

- **Misma fecha para aviso y para el paso automático** — se evita que la campana diga un día y el cambio de estado ocurra en otro.
- **Seis meses de anticipación** — es la ventana que la campana ya usa. No se inventa otro plazo.
- **El día de la fecha límite ya está cumplido** — ese día el expediente pasa a concentración y deja de aparecer como “por vencer”.
- **Promoción al abrir el sistema, además del comando diario** — el schedule de Laravel no corre solo; hace falta cron en el servidor. Mientras tanto, entrar al sistema mueve los expedientes de la dependencia y el departamento del usuario.
- **Sin `plazo_at` o sin fecha de creación no hay acción** — no se adivina el plazo ni se usa la fecha de captura del registro.

## Riesgos y consideraciones

- En producción el comando diario solo corre si el servidor ejecuta `php artisan schedule:run` cada minuto. Sin eso, el paso automático ocurre cuando alguien de esa dependencia y departamento entra al sistema, o al guardar el expediente.
- El 29 de febrero sigue la suma de años de Carbon. No hubo un caso de negocio distinto para esa fecha.
- Un expediente que pasa a concentración puede seguir en la lista vieja de “vencidos” si su fecha de cierre ya pasó. Esa lista no se rediseña en esta feature.
- `aplicarReglasExpediente` puede cambiar el `plazo_at` de la serie al guardar. La promoción se evalúa después de esa actualización.

## Fuera de alcance (recordatorio)

No se implementa el vencimiento de concentración ni el destino final (conservación, eliminación, muestreo).
