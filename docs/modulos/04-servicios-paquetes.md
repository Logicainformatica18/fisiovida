# Módulo 4 · Servicios y paquetes

## Catálogo (solo admin)

- **Servicios** (`services`): nombre, descripción, duración (min), precio, color
  para la agenda, activo/inactivo. No se eliminan: se desactivan.
- **Planes de paquete** (`package_plans`): nombre, servicio, número de sesiones,
  precio total, vigencia en días (opcional), activo/inactivo.
- Pantalla *Administración → Catálogo* (servicios y paquetes).

## Paquetes del paciente (todos los roles)

- `patient_packages`: copia del plan al momento de la venta (nombre, servicio,
  sesiones, precio de lista, descuento, total), fecha de compra, vencimiento
  opcional (compra + vigencia), anulación (admin, con motivo).
- Estado calculado: **activo**, **agotado** (sin sesiones), **vencido** (pasó la
  fecha con sesiones pendientes) o **anulado**.
- `package_usages`: cada sesión consumida (fecha, nota, `appointment_id`
  opcional desde el Módulo 6). Solo se consume con el paquete activo. El admin
  puede revertir un consumo (con motivo).
- `package_extensions`: el admin amplía el vencimiento (fecha anterior, nueva y
  motivo). Un paquete vencido vuelve a estar activo si se amplía.
- Pagos parciales del paquete: Módulo 7 (saldo pendiente). Descuentos: Módulo 5.
- Pestaña *Paquetes* en la ficha del paciente.

## Dinero

Montos guardados como **enteros en céntimos** (sin errores de redondeo); la
interfaz muestra `S/ 1,234.50`.
