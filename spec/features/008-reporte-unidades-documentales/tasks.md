# 008 · Unidades documentales en el reporte de expedientes — Tareas

**Ticket:** —

## Investigación

- [x] Revisar `Reportes.vue`, `ReporteController` y `pdf/expedientes.blade.php`.

## Implementación

- [x] Casilla y bloque bajo cada expediente en `resources/js/admin/Reportes.vue`.
- [x] Pasar `incluir_unidades` desde `ReporteController::generarPDF`.
- [x] Imprimir tipo, nombre y descripción en `resources/views/pdf/expedientes.blade.php`.
- [x] Prueba de la vista PDF en `tests/Feature/ReporteExpedientesUnidadesPdfTest.php`.

## Validación

- [x] `php artisan test --filter=ReporteExpedientesUnidadesPdfTest`.
- [ ] Validar la casilla en la pantalla de reportes (hace falta sesión iniciada).
- [x] Validar contra los criterios de aceptación de `spec.md`.
- [x] Mover la feature a "Hecho" en `../../constitution/roadmap.md`.
