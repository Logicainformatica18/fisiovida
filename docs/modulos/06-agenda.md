# Módulo 6 · Agenda

## Reglas aprobadas

- Vista **día** con una columna por profesional, vista **semana** y **lista** en
  el celular.
- **Sin cruces**: un profesional ni un paciente pueden tener dos citas que se
  superpongan (comprobación dentro de una transacción con bloqueo de filas).
- Respeta el **horario de atención** y los **feriados/cierres** configurados.
- **Inasistencia**: no se cobra ni descuenta sesión del paquete.
- Aquí se instala el **combobox de pacientes** (`@radix-ui/react-popover` +
  `cmdk`, aprobados).

## Diseño

- `appointments`: paciente, profesional, servicio, paquete (opcional),
  `starts_at`, `ends_at`, estado (`programada`, `confirmada`, `atendida`,
  `no_asistio`, `cancelada`), precio del servicio al reservar (céntimos; 0 si va
  con paquete), nota administrativa (cifrada), cancelación con motivo, columnas
  de auditoría.
- Solo las citas **canceladas** liberan el horario.
- Al marcar **atendida** una cita con paquete se descuenta una sesión
  (`package_usages.appointment_id`); si luego cambia de estado, la sesión se
  devuelve automáticamente.
- Se agrega `appointment_id` **opcional** a `progress_notes` (notas SOAP) y a
  `patient_media` (fotos/videos), como se aprobó.
- Pestaña *Citas* en la ficha del paciente.

## Permisos

Los tres roles gestionan la agenda (crear, reprogramar, cambiar estado y
cancelar con motivo). La agenda no muestra datos clínicos.
