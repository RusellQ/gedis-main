# 009 · Plazo de trámite y paso a concentración — Tareas

**Ticket:** —

## Investigación

- [x] Revisar la campana en `AppServiceProvider` y el cambio de estado en `ExpedienteController`.
- [x] Confirmar que `plazo_at` vive en la serie y `fecha_creacion` en el expediente.

## Implementación

- [x] Servicio con la fecha límite, el aviso de 6 meses y la promoción a concentración.
- [x] Aplicar la promoción al crear, editar y cambiar a trámite.
- [x] Ajustar la campana y el texto del aviso.
- [x] Comando `expedientes:promover-tramite` programado cada día.
- [x] Escribir `fecha_concentracion` al pasar a concentración, manual o automático, sin pisar una fecha ya guardada. La columna se creó directo en MySQL, sin migración.
- [x] Mostrar en las pantallas de alta y edición el mensaje cuando el expediente queda en concentración.
- [x] Sin migración ni variables de entorno nuevas.

## Validación

- [x] Pruebas de unidad de las fechas de cierre, del aviso y del plazo cumplido.
- [x] `php artisan test --filter=CicloVitalTramiteServiceTest`.
- [x] Mover la feature a "Hecho" en `../../constitution/roadmap.md`.
