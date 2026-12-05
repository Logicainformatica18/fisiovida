# Módulo 5 · Descuentos

## Reglas aprobadas

- El **admin** define descuentos predefinidos: porcentaje o monto fijo, con
  vigencia (desde / hasta opcional) y activo/inactivo.
- **Cualquier rol** puede aplicar un descuento predefinido vigente.
- **Descuentos manuales** (porcentaje o monto libre): solo el admin, con motivo
  obligatorio.
- Se registra **quién** aplicó cada descuento, cuándo, a qué y con qué valor.

## Diseño

- `discounts`: nombre, tipo (`porcentaje` | `monto`), valor (porcentaje entero
  1–100 o monto en céntimos), `valid_from`, `valid_until`, `is_active`.
- `discount_applications` (polimórfica): a qué se aplicó (`patient_package` en
  este módulo; cargos de citas en el Módulo 7), descuento predefinido o manual,
  tipo, valor, monto descontado en céntimos, motivo, quién lo aplicó.
- Cálculo: porcentaje → redondeo al céntimo; monto → nunca mayor que el precio.
- Se aplica al **vender un paquete** (Módulo 4) y al **registrar el cargo** de
  una cita (Módulo 7).
- Catálogo → sección *Descuentos* (alta/edición) y últimos descuentos aplicados.
