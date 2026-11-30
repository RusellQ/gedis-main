# 007 · Bajas por POST — Plan

**Estado:** implementado ✅
**Ticket:** —

_Cómo se implementa lo descrito en `spec.md`. Debe respetar la `constitution/`._

## Enfoque

La misma acción de cada controlador se registra también por `POST` en la misma URI, y el frontend deja de usar `axios.delete`. El verbo HTTP cambia; el método PHP, las validaciones, los roles y los filtros por dependencia no. Encaja con el stack: rutas en `routes/web.php` (grupo `web`, CSRF incluido) y Axios ya usado para el resto de altas. No hace falta paquete nuevo, migración ni tocar Mongo.

Se mantienen `DELETE` y `POST` en la misma URI (`Route::match`). En el dominio publicado solo llegará el `POST`. Donde el servidor sí acepte `DELETE` (local, o un JS viejo en caché), la ruta sigue resolviendo al mismo método.

## Hallazgos de investigación

Rutas `Route::delete` en `routes/web.php` y el Vue que las llama:

| Método HTTP actual | URI | Controlador | Llamada Vue |
|---|---|---|---|
| `DELETE` | `/admin/catalogo/fondos/{id}` | `FondoController@destroy` | `AdminCatalogo.vue` (`axios.delete`) |
| `DELETE` | `/admin/catalogo/subfondos/{id}` | `SubfondoController@destroy` | `AdminCatalogo.vue` |
| `DELETE` | `/admin/catalogo/secciones/{id}` | `SeccionController@destroy` | `AdminCatalogo.vue` |
| `DELETE` | `/admin/catalogo/series/{id}` | `SerieController@destroy` | `AdminCatalogo.vue` |
| `DELETE` | `/admin/catalogo/subseries/{id}` | `SubserieController@destroy` | `AdminCatalogo.vue` |
| `DELETE` | `/bajaexpediente/{id}` (`auth`) | `ExpedienteController@darDeBaja` | `Individual.vue` — el motivo va en `data: { motivo_baja }` |
| `DELETE` | `/users/{id}` | `UsersController@destroy` | `Listuser.vue` |
| `DELETE` | `/documentos/{documentId}` | `DocumentoController@deleteDocument` | `Consultar.vue` |
| `DELETE` | `/api/correspondencia/{id}` (`auth`) | `CorrespondenciaController@destroy` | `CorrespondenciaBandeja.vue`, `CorrespondenciaExplorer.vue`, `Correspondencia.vue` |

No hay formularios Blade con `@method('DELETE')`. `tests/Feature/ContrasenaTemporalTest.php` usa `User::query()->delete()` de Eloquent, no la ruta HTTP. Axios ya envía `X-XSRF-TOKEN` desde la cookie de Laravel; `POST /users`, `POST /documentos` y `POST /api/correspondencia` ya pasan por `VerifyCsrfToken`. Esas URIs de alta no chocan con un `POST` al recurso con `{id}`:

- `POST /users` (alta) frente a `POST /users/{id}`.
- `POST /documentos` frente a `POST /documentos/{documentId}`.
- `POST /api/correspondencia` frente a `POST /api/correspondencia/{id}` (las acciones ya existentes cuelgan de `/{id}/emitir`, `/remitir`, etc.).

`PUT` del catálogo, usuarios, expedientes y correspondencia queda fuera: el bloqueo reportado es solo `DELETE`.

## Archivos afectados

| Archivo | Tipo de cambio |
|---|---|
| `routes/web.php` | modificar — `Route::delete` de las 9 URIs pasa a `Route::match(['post', 'delete'], ...)` con el mismo controlador, nombre y middleware |
| `resources/js/admin/AdminCatalogo.vue` | modificar — `axios.delete` → `axios.post` |
| `resources/js/admin/Listuser.vue` | modificar — `axios.delete` → `axios.post` |
| `resources/js/admin/Consultar.vue` | modificar — `axios.delete` → `axios.post` |
| `resources/js/admin/Individual.vue` | modificar — `axios.post(url, { motivo_baja })` (el cuerpo deja de ir en la clave `data` de la config de DELETE) |
| `resources/js/admin/CorrespondenciaBandeja.vue` | modificar — `axios.delete` → `axios.post` |
| `resources/js/admin/CorrespondenciaExplorer.vue` | modificar — `axios.delete` → `axios.post` |
| `resources/js/admin/Correspondencia.vue` | modificar — `axios.delete` → `axios.post` |

Los controladores no se editan: `destroy`, `deleteDocument` y `darDeBaja` siguen igual.

## Implementación

1. En `routes/web.php`, sustituir cada `Route::delete` listado arriba por `Route::match(['post', 'delete'], ...)`. Conservar el nombre `users.destroy` y `expediente.baja`, y el `middleware('auth')` de baja y del grupo de correspondencia.
2. En cada Vue de la tabla, cambiar la llamada a `axios.post` con la misma URL. En `Individual.vue`, enviar `{ motivo_baja }` como cuerpo del `POST`, no como `config.data`.
3. Confirmar que no queda ningún `axios.delete` en `resources/js/`.
4. Compilar assets (`npm run build`) para que el dominio sirva el JS nuevo. Sin ese build, el navegador seguiría pidiendo `DELETE`.

## Decisiones

- **Misma URI, verbo `POST`, y `DELETE` sigue registrado** — el dominio bloquea el verbo, no la ruta. Se descartó inventar URLs nuevas (`/eliminar/...`) y se descartó quitar `DELETE` del todo: un asset en caché o un entorno local seguirían llegando al mismo método donde el servidor lo permita.
- **No usar `_method=DELETE` en el cuerpo** — el frontend ya habla JSON con Axios. Un `POST` real evita que un filtro que inspecciona el cuerpo siga viendo un delete encubierto, y no depende del method spoofing de Laravel.
- **Controladores intactos** — el fallo es de transporte. Roles, CSRF, motivo de baja y reglas de hijos no se reescriben.
- **`PUT` fuera** — no hay reporte de que el dominio lo bloquee. Meterlo aquí mezclaría ediciones con bajas.

## Riesgos

- **Cuerpo de la baja** — `axios.delete(url, { data })` no se traduce a `axios.post(url, { data })`. El motivo tiene que ir en el segundo argumento plano. Si no, `darDeBaja` rechaza la petición por motivo vacío.
- **Assets viejos** — hace falta desplegar `public/build`. Un JS en caché seguirá enviando `DELETE` y el dominio lo seguirá cortando.
- **CSRF** — `POST` ya se verifica. No agregar estas URIs a `$except` de `VerifyCsrfToken`. Si el token falta, la respuesta debe ser 419, igual que el resto de `POST`.
- **Rutas sin `auth`** — varias bajas (catálogo, usuarios, documentos) hoy no llevan `middleware('auth')` explícito. Esta feature no cierra esa deuda: no ampliar ni relajar permisos.
- **Correspondencia legacy** — `Correspondencia.vue` sigue llamando al delete. Hay que cambiarla aunque la navegación activa sea la del 005 (bandeja / explorador).

## Impacto en datos / permisos

Ninguno en MySQL ni en Mongo. No hay migración. Los mismos métodos siguen aplicando roles y alcance por dependencia/departamento. Solo cambia el verbo HTTP aceptado por esas nueve rutas.
