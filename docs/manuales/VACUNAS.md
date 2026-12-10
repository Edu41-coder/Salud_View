# Manual de vacunas — Salud View

Para el personal que vacuna (enfermería y médicos del centro). Entra a **Vacunas** desde el inicio. Tu cuenta tiene que tener el rol **enfermería** o **médico** y estar vinculada a tu ficha de **Personal** activa en el centro (lo hace el administrador del centro).

El módulo solo aparece si el centro lo tiene activo (`vacunas` en la configuración).

## Ver el carnet de un paciente

1. En **Vacunas**, busca al paciente por CI o por nombre y pulsa su nombre. También llegas desde su historia clínica con **Carnet de vacunas**.
2. El carnet muestra cada dosis del esquema con su estado:
   - **Aplicada**: con la fecha, el lote y el centro donde se aplicó.
   - **Ya le toca**: tiene la edad para esa dosis.
   - **Atrasada**: pasó la edad (más los días de gracia del centro, 30 por defecto) y no se aplicó.
   - **Pendiente**: todavía no tiene la edad.
   - **Fuera de edad**: pasó la edad máxima para esa dosis.
   - **A demanda**: vacunas sin edad fija (por ejemplo, antiinfluenza de adultos o antitetánica).

El carnet es **compartido** entre los centros del municipio: si el niño se vacunó en otro centro que usa Salud View, esas dosis aparecen aquí (después de que los dos centros sincronicen), con el nombre del centro.

## Registrar una dosis

En el carnet, en **Registrar dosis**:

1. **Vacuna y dosis** (por ejemplo, «Pentavalente · 2.ª»).
2. **Fecha** de aplicación (no puede ser futura ni anterior al nacimiento).
3. **Lote** (opcional, pero recomendado).
4. Si la dosis se aplicó en otro lugar y la estás copiando del carnet físico, marca **Aplicada en otro lugar (la copio del carnet físico)**. Esas dosis completan el carnet pero no cuentan en el reporte del centro.
5. **Registrar**.

Una misma dosis no se registra dos veces (salvo las vacunas a demanda). Si te equivocaste, anula la dosis desde el carnet: solo puede anularla el centro que la registró.

## Seguimiento: niños con dosis por aplicar

El inicio de **Vacunas** muestra los niños menores de 5 años registrados o vacunados en el centro que tienen dosis **atrasadas** o que **ya les tocan**. Sirve para la visita domiciliaria o para llamar a la familia.

Si el centro usa los **avisos por SMS o WhatsApp**, cada lunes el sistema avisa a la familia de los niños **registrados en este centro** (como mucho una vez al mes; a los registrados en otro centro les avisa el suyo), siempre que haya aceptado recibir avisos en la ficha del paciente. El mensaje no dice el nombre del niño ni qué vacunas le faltan: solo que se acerquen con el carnet.

## Reporte

**Reportes → Dosis aplicadas**: dosis aplicadas en el centro por vacuna y grupo de edad, en pantalla y en CSV para Excel. Solo cifras, sin nombres. Lo ven el personal de salud y el administrador del centro; el responsable municipal ve la suma de todos los centros en el **consolidado**.

## El esquema de vacunación

El esquema que trae el sistema es **de referencia**: el administrador debe revisarlo con el PAI del SEDES y, si cambia, cargarlo con `php artisan salud:pai` (ver la [guía de instalación](../INSTALACION.md)).
