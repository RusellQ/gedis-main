# 007 · Bajas por POST

**Estado:** implementado ✅
**Ticket:** —

## Qué hace

Quien elimina un registro desde el panel (catálogo, usuario, documento, expediente o correspondencia) sigue viendo la misma confirmación y el mismo resultado. La petición que hoy sale como `DELETE` sale como `POST`, para que el dominio en producción no la bloquee.

## Por qué

El dominio donde ya está publicado GEDIS rechaza todas las peticiones `DELETE`. Esas acciones fallan en producción aunque en local respondan bien. Hace falta ahora porque las bajas del catálogo, de usuarios, de documentos, de expedientes y de correspondencia no se pueden completar en el sitio publicado.

## Para quién

- Personal operativo AGQROO que da de baja expedientes o documentos.
- Administradores (`root`) que dan de baja niveles del catálogo, usuarios o correspondencia.
- Equipo técnico, que despliega el mismo comportamiento en el dominio que bloquea `DELETE`.

## Criterios de aceptación

_Condiciones verificables que deben cumplirse para dar la feature por terminada. Redacta cada una de forma que se pueda comprobar con un sí/no. Marca `[x]` al cumplirse._

- [x] En el dominio que bloquea `DELETE`, eliminar un fondo, subfondo, sección, serie o subserie desde Administración del catálogo responde con éxito (o con el mismo error de negocio de hoy, por ejemplo si tiene hijos) y la petición HTTP es `POST`.
- [x] Eliminar un usuario desde el listado, eliminar un documento desde consulta y dar de baja un expediente (con motivo) completan la misma acción de hoy mediante `POST`. El motivo de baja sigue siendo obligatorio y viaja en el cuerpo.
- [x] Eliminar una correspondencia desde bandeja, recepción/explorador y la pantalla previa de correspondencia usa `POST` y conserva permisos, confirmación y mensajes en español.
- [x] Un `POST` sin sesión, sin token CSRF o sin el rol que ya exigía la acción no borra el registro y devuelve el mismo tipo de rechazo que la ruta actual (401/403/419 o el error de negocio ya existente).
- [x] No hay migración ni cambio de columnas. Las reglas de borrado (hijos del catálogo, baja de expediente, roles) siguen en los controladores actuales.

## Fuera de alcance

- No se cambian `PUT` ni `PATCH`. Si el dominio también los bloquea, queda como seguimiento aparte.
- No se altera la lógica de dominio: jerarquía, ciclo vital, reglas documentales, filtros por dependencia ni textos de confirmación.
- No se abre `routes/api.php` ni se convierte la app en API pública. `/api/correspondencia/...` sigue siendo ruta web autenticada.
- No se reescriben los `->delete()` de Eloquent ni los borrados de pruebas PHPUnit: no son peticiones HTTP.
- No se rediseñan pantallas ni se unifican las URLs de baja.
