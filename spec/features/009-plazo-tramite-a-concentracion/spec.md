# 009 · Plazo de trámite y paso a concentración

**Estado:** implementado ✅
**Ticket:** —

## Qué hace

Cuando un expediente está en trámite, el sistema cuenta su plazo con la fecha de creación del expediente y los años de archivo de trámite de su serie (`plazo_at`). El cierre cae el mismo día y mes, tantos años después como indique ese plazo: el año de creación no se suma como un año extra.

Si esa fecha está por llegar, la campana avisa para pasarlo a concentración. Si la fecha ya se cumplió y el expediente sigue en trámite, el sistema lo pasa a concentración sin esperar a que alguien lo mueva. Eso también ocurre al guardarlo o editarlo como trámite cuando la fecha de creación ya es antigua.

## Por qué

La campana solo comparaba la fecha de cierre con el calendario y no movía el expediente. Un archivo de 2020 capturado en 2026 se quedaba en trámite aunque su plazo ya hubiera corrido.

## Para quién

Personal operativo y de archivo de AGQROO que captura expedientes y atiende la campana de avisos, dentro de su dependencia y departamento.

## Criterios de aceptación

- [x] Un expediente en trámite creado el 15 de marzo de 2025 con `plazo_at` de 3 años tiene como cierre de trámite el 15 de marzo de 2028.
- [x] Un expediente creado el 4 de junio de 2020 con `plazo_at` de 3 años cierra el trámite el 4 de junio de 2023. El año 2020 no alarga el plazo.
- [x] La campana muestra el aviso cuando faltan como máximo 6 meses para esa fecha, y el texto indica el día en que vence el trámite.
- [x] Si esa fecha es hoy o ya pasó, el expediente pasa a concentración: al guardarlo, al editarlo, al abrir el sistema en su dependencia y departamento, y con el comando diario.
- [x] La fecha en que se captura el registro en GEDIS no entra en el cálculo. Sin fecha de creación o sin `plazo_at` en la serie, el expediente no se mueve ni entra en este aviso.
- [x] El aviso de trámite sigue limitado a la dependencia y el departamento del usuario.
- [x] Al pasar a concentración, a mano o en automático, se guarda `fecha_concentracion` en `expedientes` con el día del cambio. Si ya tenía fecha, no se modifica.

## Fuera de alcance

- El plazo de concentración (`plazo_ac`), el paso automático a histórico y la baja documental.
- Cambiar el criterio de la pantalla y el PDF de expedientes vencidos, que siguen su regla actual.
- Definir un plazo de aviso distinto de los 6 meses que ya usa la campana.
