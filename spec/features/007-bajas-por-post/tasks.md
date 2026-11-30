# 007 · Bajas por POST — Tareas

**Ticket:** —

_Checklist accionable derivada del `plan.md`. Tareas pequeñas y concretas; marca `[x]` al completarlas._

## Investigación

- [x] Releer las 9 rutas `DELETE` de `routes/web.php` y confirmar que ninguna otra llamada (`axios.delete`, `fetch` con método DELETE, formulario `@method('DELETE')`) quedó fuera de `resources/js/` y `resources/views/`.

## Implementación

- [x] Cambiar en `routes/web.php` las 9 rutas `Route::delete` a `Route::match(['post', 'delete'], ...)` sin mover controlador, nombre ni middleware.
- [x] `AdminCatalogo.vue`: `axios.post` en las cinco bajas del catálogo.
- [x] `Listuser.vue`: `axios.post` al eliminar usuario.
- [x] `Consultar.vue`: `axios.post` al eliminar documento.
- [x] `Individual.vue`: `axios.post(\`/bajaexpediente/${id}\`, { motivo_baja })`.
- [x] `CorrespondenciaBandeja.vue`, `CorrespondenciaExplorer.vue` y `Correspondencia.vue`: `axios.post` al eliminar correspondencia.
- [x] Buscar `axios.delete` en `resources/js/` y dejarlo en cero.

## Validación

- [x] `npm run build` (o `npm run dev`) sin errores en lo tocado.
- [x] Probar en UI, con el rol que ya podía borrar: catálogo, usuario, documento, baja de expediente con motivo vacío (debe fallar) y con motivo (debe completar), y correspondencia.
- [x] Confirmar en la red del navegador que esas acciones salen como `POST` y que un `POST` sin CSRF no borra.
- [x] Validar contra los criterios de aceptación de `spec.md`.
- [x] Mover la feature a "Hecho" en `../../constitution/roadmap.md` (y quitarla de "Siguiente" si estaba).
