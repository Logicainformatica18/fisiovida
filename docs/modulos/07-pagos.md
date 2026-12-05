# Módulo 7 · Pagos

## Objetivo

Registrar lo que paga cada paciente por sus citas y paquetes, ver el saldo
pendiente y entregar un comprobante interno en PDF. **No es un comprobante
electrónico SUNAT.**

## Alcance

- **Cargos** (lo que se puede cobrar):
  - **Citas** programadas, confirmadas o atendidas con precio mayor a cero
    (las de paquete cuestan S/ 0.00). *No asistió* y *cancelada* no se cobran.
  - **Paquetes** vendidos y no anulados.
- **Saldo** de cada cargo = total − pagos vigentes asignados.
  **Deuda** del paciente = saldo de citas *atendidas* + saldo de paquetes (lo ya
  recibido). Las citas futuras pueden pagarse por adelantado, pero no cuentan
  como deuda.
- **Pago:** fecha, método (efectivo, Yape, Plin, tarjeta, transferencia),
  N.º de operación opcional, nota opcional (cifrada) y la **asignación** del
  monto a uno o varios cargos. Se permiten pagos parciales.
- **Descuento en una cita:** predefinido (cualquier rol) o manual (solo admin,
  con motivo), mientras la cita no tenga pagos.
- **Anulación:** solo el admin, con motivo. **Nunca se borra**: el pago queda
  visible como anulado y su número de comprobante no se reutiliza.
- **Comprobante interno PDF** (dompdf) con numeración correlativa `R-000001`.
  Si el pago está anulado, el PDF lo indica. Cada descarga queda en auditoría.
- **Pantallas:**
  - Pestaña **Pagos** del paciente: deuda, cargos pendientes, historial de pagos.
  - **Caja** (menú): pagos de un día con totales por método. El admin puede
    elegir un rango de fechas (ingresos); los demás roles, solo un día.
- Paquetes y citas del paciente muestran lo pagado y el saldo.

## Permisos

| Acción | Admin | Fisioterapeuta | Recepción |
|---|---|---|---|
| Ver pagos / caja del día | ✔ | ✔ | ✔ |
| Registrar pago, descargar comprobante | ✔ | ✔ | ✔ |
| Descuento predefinido en cita | ✔ | ✔ | ✔ |
| Descuento manual | ✔ | — | — |
| Anular pago | ✔ | — | — |
| Caja por rango de fechas (ingresos) | ✔ | — | — |

## Reglas de consistencia

- La suma de lo asignado es el monto del pago (no hay saldo a favor).
- Nada se asigna por encima del saldo del cargo (con bloqueo de filas).
- Una cita con pagos vigentes no puede cancelarse, marcarse "no asistió" ni
  cambiar de servicio o paquete; un paquete con pagos vigentes no puede anularse.
  Primero el admin anula el pago.

## Datos

- `payments`: number (único), patient_id, paid_on, method, amount_cents,
  reference, notes (cifrado), voided_at/by, void_reason, auditoría.
- `payment_allocations`: payment_id, allocatable (cita o paquete), amount_cents.
- `appointments.discount_cents` + registro en `discount_applications`.
