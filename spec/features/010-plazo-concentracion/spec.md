# 010 · Plazo de concentración y decisión

**Estado:** implementado ✅
**Ticket:** —

## Qué hace

Cuando un expediente está en concentración, el plazo se cuenta desde `fecha_concentracion` más los años de `plazo_ac` de su serie, el mismo día y mes. Si tiene `ampliacion_fecha_concentracion`, esa fecha es el nuevo vencimiento.

La campana avisa cuando faltan 6 meses o menos, y también cuando la fecha ya pasó. El sistema no cambia el estado solo. En la ficha, quien atiende el aviso elige: ampliar la concentración, mandarlo a histórico o darlo de baja.

## Por qué

El plazo de concentración no se vigilaba. La campana seguía usando la fecha de cierre y mostraba avisos que no correspondían a este plazo.

## Para quién

Personal operativo y de archivo de AGQROO, dentro de su dependencia y departamento.

## Criterios de aceptación

- [x] Un ingreso a concentración el 1 de enero de 2004 con `plazo_ac` de 3 años vence el 1 de enero de 2007.
- [x] Si se amplía 2 años, `ampliacion_fecha_concentracion` queda en el 1 de enero de 2009 y esa pasa a ser la fecha que vigila la campana.
- [x] Dentro de los 6 meses previos la campana dice que la concentración está por vencer. El día del vencimiento, o después, dice que ya venció.
- [x] En la ficha, solo en ese aviso, aparecen ampliar, mandar a histórico y dar de baja.
- [x] Ampliar pide los años, suma esa cantidad a la fecha que estaba vigente y guarda el resultado. No mueve `fecha_concentracion` ni el `plazo_ac` de la serie.
- [x] Sin fecha de ingreso o sin `plazo_ac`, y sin ampliación, no hay aviso ni ampliación.

## Fuera de alcance

- Pasar a histórico o a baja de forma automática.
- Cambiar la pantalla de expedientes vencidos ni el PDF.
- Crear una migración de Laravel: la columna ya está en MySQL.
